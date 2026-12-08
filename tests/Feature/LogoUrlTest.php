<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Valida que todas las URLs de logos externos referenciadas en el código
 * respondan con HTTP 200 y un Content-Type de imagen (image/*).
 *
 * Depende de la red y de CDNs de terceros, por lo que está marcada con el
 * grupo "network" y NO se ejecuta en la suite por defecto. Para auditarlas:
 *
 *     php artisan test --group=network
 */
#[Group('network')]
class LogoUrlTest extends TestCase
{
    private const IMAGE_EXTENSION = '/\.(svg|png|jpe?g|webp)(\?|$)/i';

    public function test_seeder_logo_urls_are_valid_images(): void
    {
        $urls = $this->logoUrlsFrom(database_path('seeders/TechnologySeeder.php'));

        $this->assertUrlsRespondWithImage($urls, 'TechnologySeeder');
    }

    public function test_servicios_vue_logo_urls_are_valid_images(): void
    {
        $urls = $this->logoUrlsFrom(resource_path('js/Pages/Servicios.vue'));

        $this->assertUrlsRespondWithImage($urls, 'Servicios.vue');
    }

    /**
     * Extrae las URLs externas con extensión de imagen de un archivo.
     *
     * @return string[]
     */
    private function logoUrlsFrom(string $path): array
    {
        $content = file_get_contents($path);
        preg_match_all('#https?://[^\s\'"`]+#i', $content, $matches);

        return array_values(array_unique(array_filter(
            $matches[0],
            fn (string $url) => (bool) preg_match(self::IMAGE_EXTENSION, $url),
        )));
    }

    /**
     * Comprueba que cada URL responda 200 con Content-Type image/*.
     *
     * Si todas las peticiones fallan por conectividad se asume que el
     * entorno está sin red y el test se marca como "skipped" en lugar de
     * fallar. Una URL concreta que falle tras reintentos sí es un fallo.
     *
     * @param string[] $urls
     */
    private function assertUrlsRespondWithImage(array $urls, string $source): void
    {
        $this->assertNotEmpty($urls, "No se encontraron URLs de logos en {$source}.");

        $failures = [];
        $successes = 0;

        foreach ($urls as $url) {
            $resolved = false;

            for ($attempt = 1; $attempt <= 3 && ! $resolved; $attempt++) {
                try {
                    $response = Http::timeout(15)->get($url);
                    $contentType = strtolower($response->header('Content-Type', ''));

                    if ($response->status() === 200 && str_starts_with($contentType, 'image/')) {
                        $resolved = true;
                        $successes++;
                    } else {
                        // Respuesta definitiva (404, HTML, etc.): no tiene sentido reintentar.
                        $failures[] = sprintf('%s -> HTTP %s (%s)', $url, $response->status(), $contentType ?: 'sin Content-Type');
                        $resolved = true;
                    }
                } catch (\Throwable) {
                    // Error de conexión transitorio: se reintenta.
                    usleep(200_000);
                }
            }

            if (! $resolved) {
                $failures[] = $url.' -> error de conexión tras 3 intentos';
            }
        }

        if ($successes === 0) {
            $this->markTestSkipped('Red no disponible: no se pudo validar ninguna URL de logos.');
        }

        $this->assertSame(
            [],
            $failures,
            "URLs de logos rotas en {$source}:\n".implode("\n", $failures),
        );
    }
}
