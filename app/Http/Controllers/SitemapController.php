<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * SEO server-side: sitemap.xml y robots.txt generados desde las rutas públicas.
 * El dominio sale de config('app.url') para que sea correcto en producción.
 */
class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $base = rtrim((string) config('app.url'), '/');

        $urls = [
            ['loc' => $base.'/', 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => $base.'/servicios', 'changefreq' => 'monthly', 'priority' => '0.9'],
            ['loc' => $base.'/portafolio', 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => $base.'/contacto', 'changefreq' => 'monthly', 'priority' => '0.8'],
            ['loc' => $base.'/privacidad', 'changefreq' => 'yearly', 'priority' => '0.3'],
            ['loc' => $base.'/terminos', 'changefreq' => 'yearly', 'priority' => '0.3'],
        ];

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $sitemap = rtrim((string) config('app.url'), '/').'/sitemap.xml';

        return response("User-agent: *\nDisallow:\n\nSitemap: {$sitemap}\n")
            ->header('Content-Type', 'text/plain');
    }
}
