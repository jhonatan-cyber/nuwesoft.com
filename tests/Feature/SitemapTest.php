<?php

namespace Tests\Feature;

use Tests\TestCase;

class SitemapTest extends TestCase
{
    public function test_sitemap_xml_contains_all_public_routes(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml');

        $base = rtrim((string) config('app.url'), '/');

        foreach (['/', '/servicios', '/portafolio', '/contacto', '/privacidad', '/terminos'] as $path) {
            $response->assertSee('<loc>'.$base.$path.'</loc>', false);
        }

        $response->assertSee('<urlset', false);
    }

    public function test_robots_txt_points_to_the_sitemap(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=utf-8');
        $response->assertSee('User-agent: *', false);
        $response->assertSee('Sitemap: '.rtrim((string) config('app.url'), '/').'/sitemap.xml', false);
    }
}
