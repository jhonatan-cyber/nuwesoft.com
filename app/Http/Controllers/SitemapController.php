<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class SitemapController extends Controller
{
    public function __invoke()
    {
        $projects = Project::where('is_active', true)
            ->latest('created_at')
            ->get(['id', 'name', 'slug', 'created_at', 'updated_at']);

        $categories = ['web', 'mobile', 'design', 'other'];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        
        // Static pages
        $staticPages = [
            ['loc' => '/', 'priority' => '1.0', 'changefreq' => 'weekly'],
            ['loc' => '/servicios', 'priority' => '0.9', 'changefreq' => 'monthly'],
            ['loc' => '/portafolio', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => '/contacto', 'priority' => '0.7', 'changefreq' => 'monthly'],
        ];

        foreach ($staticPages as $page) {
            $xml .= '<url>';
            $xml .= '<loc>' . url($page['loc']) . '</loc>';
            $xml .= '<lastmod>' . now()->toIso8601DateString() . '</lastmod>';
            $xml .= '<changefreq>' . $page['changefreq'] . '</changefreq>';
            $xml .= '<priority>' . $page['priority'] . '</priority>';
            $xml .= '</url>';
        }

        // Dynamic project pages
        foreach ($projects as $project) {
            $xml .= '<url>';
            $xml .= '<loc>' . url('/portafolio#' . $project->id) . '</loc>';
            $xml .= '<lastmod>' . $project->updated_at->toIso8601DateString() . '</lastmod>';
            $xml .= '<changefreq>weekly</changefreq>';
            $xml .= '<priority>0.6</priority>';
            $xml .= '</url>';
        }

        $xml .= '</urlset>';

        return Response::make($xml, 200, [
            'Content-Type' => 'application/xml',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
