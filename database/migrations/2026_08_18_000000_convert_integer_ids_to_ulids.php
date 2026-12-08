<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Camino B — Conversión en sitio de BIGINT → ULID preservando datos.
 *
 * Convierte las claves primarias enteras (BIGSERIAL) de las tablas de dominio a
 * ULID (CHAR(26)) sin perder datos ni relaciones:
 *
 *   1. Añade `new_id CHAR(26)` a cada tabla con PK entera y la rellena con ULIDs.
 *   2. Remapea las columnas FK de las tablas hijas (valor entero → ULID del padre)
 *      y recrea las constraints.
 *   3. Intercambia las PK: dropea la PK entera y su columna, renombra `new_id` → `id`
 *      y la promueve a PK.
 *
 * Orden crítico: TODAS las FKs hijas se remapean ANTES de tocar las PKs de los
 * padres, porque las constraints hijas referencian la columna `new_id` del padre.
 *
 * Es una migración orientada a PostgreSQL (UPDATE ... FROM, DROP CONSTRAINT,
 * RENAME COLUMN son sintaaxis PG). En SQLite haría falta reconstruir tablas;
 * por eso en conexiones NO pgsql (p. ej. el SQLite :memory: de los tests con
 * RefreshDatabase) es un no-op directo.
 *
 * Es IDEMPOTENTE: si las IDs ya son ULID (Camino A aplicado), es un no-op.
 * Es IRREVERSIBLE: los valores numéricos originales se descartan; `down()` lanza
 * error a propósito. Para volver atrás, restaurar desde un backup.
 */
return new class extends Migration
{
    /**
     * Tablas con PK entera a convertir (incluye el pivote, que además es hijo).
     */
    private array $parents = [
        'users',
        'projects',
        'technologies',
        'project_images',
        'project_technology',
        'contact_messages',
    ];

    /**
     * Columnas FK hijas: tabla => columna => [parent, cascade?].
     * `sessions.user_id` es solo un índice (sin constraint FK) en el esquema original.
     */
    private array $children = [
        'project_images' => [
            'project_id' => ['parent' => 'projects', 'cascade' => true],
        ],
        'project_technology' => [
            'project_id' => ['parent' => 'projects', 'cascade' => true],
            'technology_id' => ['parent' => 'technologies', 'cascade' => true],
        ],
        'sessions' => [
            'user_id' => ['parent' => 'users', 'cascade' => false],
        ],
    ];

    public function up(): void
    {
        // La conversión usa sintaxis PG (UPDATE ... FROM, ALTER TABLE ... RENAME,
        // DROP CONSTRAINT). En SQLite (tests) el esquema ya es ULID vía Camino A.
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        if ($this->alreadyUlid('projects')) {
            return;
        }

        DB::beginTransaction();

        try {
            // 1. Backfill: new_id ULID en todos los padres
            foreach ($this->parents as $table) {
                $this->backfillUlids($table);
            }

            // 2. Remapear FKs hijas (todas antes de tocar PKs de padres)
            foreach ($this->children as $child => $columns) {
                foreach ($columns as $column => $config) {
                    $this->remapForeignKey($child, $column, $config['parent'], $config['cascade']);
                }
            }

            // 3. Intercambiar PKs
            foreach ($this->parents as $table) {
                $this->swapPrimaryKey($table);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        }
    }

    public function down(): void
    {
        throw new LogicException(
            'La conversión BIGINT → ULID es irreversible: los IDs numéricos originales se descartan al convertir. Restaura desde un backup para volver atrás.'
        );
    }

    private function alreadyUlid(string $table): bool
    {
        $row = DB::selectOne(
            'SELECT data_type FROM information_schema.columns WHERE table_name = ? AND column_name = ?',
            [$table, 'id'],
        );

        return $row !== null && $row->data_type === 'character';
    }

    private function backfillUlids(string $table): void
    {
        Schema::table($table, function ($t) {
            $t->char('new_id', 26)->nullable();
        });

        // Builder fresco por fila: el query builder es stateful (acumula where entre llamadas)
        DB::table($table)->select('id')->orderBy('id')->get()->each(function ($row) use ($table) {
            DB::table($table)->where('id', $row->id)->update(['new_id' => (string) Str::ulid()]);
        });

        // Índice único necesario para que la FK hija pueda referenciar new_id
        DB::statement("CREATE UNIQUE INDEX {$table}_new_id_unique ON {$table} (new_id)");
    }

    private function remapForeignKey(string $child, string $column, string $parent, bool $cascade): void
    {
        $newColumn = $column.'_new';

        Schema::table($child, function ($t) use ($newColumn) {
            $t->char($newColumn, 26)->nullable();
        });

        // Mapeo por fila: valor entero antiguo → ULID del padre
        DB::statement(
            "UPDATE {$child} SET {$newColumn} = {$parent}.new_id FROM {$parent} WHERE {$child}.{$column} = {$parent}.id"
        );

        // Dropear la constraint FK existente (nombre real desde el catálogo)
        foreach (Schema::getForeignKeys($child) as $fk) {
            if (in_array($column, $fk['columns'], true)) {
                DB::statement("ALTER TABLE {$child} DROP CONSTRAINT IF EXISTS {$fk['name']}");
            }
        }

        Schema::table($child, function ($t) use ($column) {
            $t->dropColumn($column);
        });

        DB::statement("ALTER TABLE {$child} RENAME COLUMN {$newColumn} TO {$column}");

        if ($cascade) {
            DB::statement(
                "ALTER TABLE {$child} ADD CONSTRAINT {$child}_{$column}_foreign FOREIGN KEY ({$column}) REFERENCES {$parent} (new_id) ON DELETE CASCADE"
            );
        }

        // sessions.user_id no tenía constraint: restaurar solo el índice
        if ($child === 'sessions') {
            DB::statement("CREATE INDEX sessions_user_id_index ON sessions (user_id)");
        }
    }

    private function swapPrimaryKey(string $table): void
    {
        // Las FKs hijas dependen del índice único de `new_id`: hay que soltarlas
        // antes de dropearlo y recrearlas apuntando a la nueva PK.
        $dependentFks = [];
        foreach ($this->children as $child => $columns) {
            foreach ($columns as $column => $config) {
                if ($config['parent'] === $table && $config['cascade']) {
                    $dependentFks[] = ['child' => $child, 'column' => $column];
                    DB::statement("ALTER TABLE {$child} DROP CONSTRAINT IF EXISTS {$child}_{$column}_foreign");
                }
            }
        }

        DB::statement("ALTER TABLE {$table} DROP CONSTRAINT {$table}_pkey");
        Schema::table($table, function ($t) {
            $t->dropColumn('id');
        });
        DB::statement("ALTER TABLE {$table} RENAME COLUMN new_id TO id");
        DB::statement("ALTER TABLE {$table} ADD PRIMARY KEY (id)");
        DB::statement("DROP INDEX {$table}_new_id_unique");

        foreach ($dependentFks as $fk) {
            DB::statement(
                "ALTER TABLE {$fk['child']} ADD CONSTRAINT {$fk['child']}_{$fk['column']}_foreign FOREIGN KEY ({$fk['column']}) REFERENCES {$table} (id) ON DELETE CASCADE"
            );
        }
    }
};
