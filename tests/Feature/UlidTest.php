<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Project;
use App\Models\ProjectImage;
use App\Models\Technology;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Symfony\Component\Uid\Ulid;
use Tests\TestCase;

/**
 * Valida el contrato de IDs documentado en docs/ids.md:
 *
 * 1. Todos los modelos generan ULID válidos (26 chars Crockford, minúsculas).
 * 2. El orden lexicográfico por `id` coincide con el orden por `created_at`
 *    (los primeros 48 bits del ULID son la marca de tiempo en milisegundos).
 */
class UlidTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crockford base32 (minuscules incluidas; I/L/O/U excluidas).
     * Primer char 0-7 (timestamp < 2^48 ms ≈ año 10889).
     */
    private const ULID_PATTERN = '/^[0-7][0-9a-hjkmnp-tv-z]{25}$/i';

    public function test_all_models_generate_valid_ulid_ids(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $image = $project->images()->create([
            'image_url' => 'https://example.com/image.png',
            'public_id' => 'projects/test',
            'order_index' => 0,
        ]);
        $technology = Technology::factory()->create();
        $message = ContactMessage::create([
            'name' => 'Juan',
            'email' => 'juan@example.com',
            'message' => 'Hola desde el test',
        ]);

        foreach ([$user, $project, $image, $technology, $message] as $model) {
            $this->assertTrue(Str::isUlid($model->id), $model::class.' no generó un ULID válido: '.$model->id);
            $this->assertMatchesRegularExpression(self::ULID_PATTERN, $model->id, $model::class);
            $this->assertSame(26, strlen($model->id), $model::class);
            $this->assertSame(strtolower($model->id), $model->id, $model::class.': HasUlids genera en minúsculas');
        }
    }

    public function test_ulid_lexicographic_order_matches_created_at_order(): void
    {
        $base = CarbonImmutable::parse('2026-01-01 12:00:00');
        $offsetMs = 0;

        // Fábrica determinista: cada ULID recibe +1s de timestamp. Sin esto,
        // dos inserciones en el mismo milisegundo real harían el test no
        // determinista (el orden del ULID lo decidiría la parte aleatoria).
        // OJO: no usar Str::ulid($time) aquí — la fábrica se consulta ANTES que
        // el argumento $time, lo que causaría recursión infinita.
        Str::createUlidsUsing(function () use ($base, &$offsetMs): string {
            $offsetMs += 1000;

            return strtolower(Ulid::generate($base->addMilliseconds($offsetMs)));
        });

        try {
            $timestamps = collect(range(1, 5))
                ->map(fn (int $n): CarbonImmutable => $base->addSeconds($n));

            $projects = $timestamps->map(function (CarbonImmutable $ts): Project {
                $project = Project::factory()->create();
                $project->forceFill(['created_at' => $ts, 'updated_at' => $ts])->save();

                return $project;
            });
        } finally {
            // Restaurar la fábrica global para no filtrar a otros tests.
            Str::createUlidsUsing(null);
        }

        $this->assertSame(
            $projects->pluck('id')->sort()->values()->all(),
            $projects->pluck('id')->all(),
            'Los ULIDs generados en secuencia deben ser lexicográficamente ascendentes.',
        );

        $this->assertSame(
            $projects->pluck('id')->all(),
            Project::query()->orderBy('created_at')->pluck('id')->all(),
            'ORDER BY created_at debe devolver los ids en orden lexicográfico.',
        );

        $this->assertSame(
            $timestamps->map(fn (CarbonImmutable $ts): string => $ts->toDateTimeString())->all(),
            Project::query()->orderBy('id')->pluck('created_at')->map(fn ($ts) => $ts->toDateTimeString())->all(),
            'ORDER BY id debe devolver created_at ascendente.',
        );
    }
}
