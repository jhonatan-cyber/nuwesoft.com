# Estrategia de IDs: ULID vs UUIDv7 — Decisión

**Estado:** Decidido (agosto 2026) → **ULID** para las claves primarias de las tablas de dominio.

**Contexto:** todas las tablas usan actualmente `$table->id()` (BIGINT autoincremental). Se plantea migrar a identificadores no enumerables y ordenables por tiempo. Este documento compara ULID y UUIDv7 para este proyecto concreto y registra la decisión.

## Comparación

| Criterio | ULID | UUIDv7 |
|---|---|---|
| **Formato** | 26 chars, Crockford base32, mayúsculas | 36 chars (8-4-4-4-12), hex minúsculas con guiones |
| **Bits** | 128 (48 timestamp ms + 80 random) | 128 (48 timestamp ms + 74 random) |
| **Ordenable por tiempo** | ✅ por comparación de string | ✅ por comparación de string |
| **Soporte nativo en Laravel 13** | ✅ `HasUlids` + `$table->ulid()` + `foreignUlid()` | ⚠️ `HasUuids` genera **COMB uuid4** (híbrido timestamp+random), **no v7 real** — hay que sobreescribir `newUniqueId()` con ramsey/symfony |
| **Legibilidad humana** | Alta (sin I/L/O/U; sin ambigüedad mayúscula/minúscula) | Media (hex + guiones) |
| **Longitud en URLs** | 26 chars | 36 chars (+38%) |
| **Estándar** | Especificación comunitaria (alizain/ulid), adopción amplia (Laravel, Rails, etc.) | RFC 9562 (ISO-adjacent), tipo nativo `uuid` en PostgreSQL |
| **Tipo en BD** | `char(26)` uniforme en **todas** las bases | `char(36)` en SQLite, tipo nativo `uuid` (16 bytes) en PostgreSQL — comportamiento distinto según driver |
| **Seguridad (no enumerable)** | ✅ 80 bits random | ✅ 74 bits random |
| **Almacenamiento/índices** | CHAR(26) — irrelevante a esta escala | CHAR(36) o uuid nativo — irrelevante a esta escala |

### Verificación clave (vendor, Laravel 13.0)

`Illuminate\Support\Str::orderedUuid()` — lo que usa `HasUuids` por defecto — implementa un **COMB UUID**: `UuidFactory` con `TimestampFirstCombCodec` sobre `uuid4()`. Es ordenable por tiempo pero **no es UUIDv7 según RFC 9562**. El issue [laravel/framework#53631](https://github.com/laravel/framework/issues/53631) (nov 2024) que pedía migrar a v7 real se cerró sin cambio. Obtener v7 real requiere anular `newUniqueId()` en cada modelo:

```php
use Ramsey\Uuid\Uuid;

public function newUniqueId(): string
{
    return Uuid::v7()->toString();
}
```

## Decisión: ULID

Razones para **este** proyecto:

1. **Orden por tiempo sin código custom**: `HasUlids` da IDs lexicográficamente ordenables por creación *out of the box*. Con UUID el equivalente "gratis" de Laravel es COMB-v4 (no estándar); v7 real exige override + dependencia explícita.
2. **URLs un 28% más cortas**: las rutas de la bandeja de entrada (`contact-messages/{id}`) y del CRUD quedan más limpias.
3. **Legibilidad humana**: Crockford base32 sin caracteres confusos (I/L/O/U) — útil cuando un ID se comunica por voz o chat (soporte/QA).
4. **Uniformidad entre bases**: `char(26)` se comporta igual en PostgreSQL (dev) y SQLite (`.env.example`). El tipo nativo `uuid` de PostgreSQL no aplica en SQLite — ULID elimina esa divergencia.
5. **Escala**: almacenamiento e índices son irrelevantes en este tamaño; gana la ergonomía.
6. **Ecosistema**: Laravel trata ULID como ciudadano de primera clase (trait, columnas y FKs dedicadas).

### Cuándo reconsiderar (revisitar en el futuro)
- Si se necesita **interoperabilidad externa** con sistemas que exijan formato UUID (APIs de terceros, contratos).
- Si se quiere el **tipo nativo `uuid` de PostgreSQL** con ordenación a nivel de bytes (a costa de divergencia con SQLite).
- Si Laravel adopta v7 real en `HasUuids` (el issue #53631 podría reactivarse).

## Plan de implementación (Camino A — schema fresco)

1. **Migraciones**: `$table->id()` → `$table->ulid('id')->primary()`; `foreignId()` → `foreignUlid()` en `project_images.project_id` y `project_technology.{project_id, technology_id}`.
2. **Modelos** (5): añadir `use Illuminate\Database\Eloquent\Concerns\HasUlids;`.
3. **Route model binding**: automático — Eloquent resuelve `{project}`, `{technology}`, `{contactMessage}` por el string ULID; no se tocan controladores.
4. **Frontend**: el display cosmético `REF_{{ String(project.id).padStart(3, '0') }}` (Projects/Index) pasa a derivarse del ULID, p. ej. `String(project.id).slice(0, 3)` (los primeros chars son la marca de tiempo). Los `:key="id"` y las URLs Ziggy funcionan con strings sin cambios.
5. **Datos**: `php artisan migrate:fresh --seed` (los seeders usan `Model::create()` sin IDs hardcodeados → generan ULIDs automáticamente). **OJO: borra los datos actuales** — válido porque son semillables; si hubiera datos irremplazables, usar el Camino B (data-migration con mapeo id→ulid por fila).
6. **Verificación**: `php artisan tinker` → comprobar formato ULID con `Str::isUlid($id)` (26 chars Crockford; Laravel genera en minúsculas — el spec es case-insensitive: `^[0-7][0-9a-hjkmnp-tv-z]{25}$` con `i`) y orden lexicográfico por `id` == orden por `created_at`.

## Camino B — data-migration con preservación de datos (implementado)

Para bases existentes con datos irremplazables, hay una data-migration lista: **`database/migrations/2026_08_18_000000_convert_integer_ids_to_ulids.php`**. Convierte los IDs BIGINT existentes a ULID **por fila** (mapeo id→ulid), preservando integridad referencial y contenido.

### Cómo funciona

1. **Backfill con mapeo por fila**: para cada tabla de dominio (`users`, `projects`, `project_images`, `technologies`, `contact_messages`) añade `new_id CHAR(26) NULL` y la rellena con `Str::ulid()` por fila. El query builder se crea **fresco por fila** (`DB::table($table)->where('id', $id)->update(...)`) — el builder de Laravel es stateful y acumula los `where` entre iteraciones si se reutiliza.
2. **Reescritura de FKs**: las tablas hijas (`project_images.project_id`, `project_technology.project_id/technology_id`, `sessions.user_id`) se mapean de su FK entera al ULID del padre correspondiente (`parent_id → parent.new_id`). `sessions.user_id` solo es índice, sin FK.
3. **Swap de PK** (`swapPrimaryKey`): se sueltan las **FKs dependientes** antes de dropear el índice único/PK (PostgreSQL rechaza dropear un índice del que dependen FKs), se promueve `new_id` a PK (`primary` sobre columna existente), y se recrean las FKs como `foreignUlid` apuntando a la nueva PK. Orden de procesamiento: hijos → padres.
4. **Limpieza**: se dropean las columnas `id`/`new_id` viejas (la PK renombrada queda como `id` via `renameColumn` dentro del mismo `Schema::table`).
5. **Guard de idempotencia**: si cualquier tabla ya tiene `id CHAR(26)` (BD ya ULID) → `return` sin tocar nada. Es naturalmente idempotente además: re-ejecutarla sobre la BD convertida no-op.

### Pruebas realizadas

- **BD scratch** (`nuwesoft_caminob_test`) con el esquema antiguo (enteros) y datos reales: migración completa en ~195 ms; joins resueltos 3/3, 4/4, 1/1; nombres/descs/mensajes preservados; PKs y FKs `character(26)`.
- **Guard**: borrado el registro de la migración y re-ejecutada sobre la BD ya convertida → no-op, datos intactos.

### Uso sobre una BD real

```bash
php artisan migrate
```

Se ejecuta dentro de la transacción estándar de Laravel (PostgreSQL lo permite); si falla a mitad, no deja cambios parciales. La migración quedó **registrada como no-op** en la BD de desarrollo (`2026-08-18 00:00:00`).

### Limitaciones conocidas

- La renombrada de PK con datos grandes puede tardar en PG (reescritura de índices) — irrelevante a esta escala.
- Asume que las FKs dependientes son exactamente las 4 mapeadas; si se añade una tabla hija nueva en el futuro, la migración hay que ampliarla (o usar Camino A para schemas nuevos).

## Regla de oro
> Los IDs son **opacos** para el frontend: se tratan como strings opacas en URLs, `:key` de Vue y displays. Nunca hacer aritmética ni asumir formato numérico sobre un ID (el scanner/a11y no lo cubre; es una convención de código).
