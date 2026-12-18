<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\Project;
use App\Models\Technology;
use App\Models\Testimonial;
use App\Services\CacheService;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(CacheService $cache)
    {
        $cacheTtl = 60; // seconds

        $activeProjects = $cache->remember('dashboard.active_projects', $cacheTtl, fn () => Project::where('is_active', true)->count());
        $totalProjects = $cache->remember('dashboard.total_projects', $cacheTtl, fn () => Project::count());
        $activeTechnologies = $cache->remember('dashboard.active_technologies', $cacheTtl, fn () => Technology::where('is_active', true)->count());
        $totalTechnologies = $cache->remember('dashboard.total_technologies', $cacheTtl, fn () => Technology::count());
        $pendingMessages = $cache->remember('dashboard.pending_messages', $cacheTtl, fn () => ContactMessage::count());
        $unreadMessages = $cache->remember('dashboard.unread_messages', $cacheTtl, fn () => ContactMessage::whereNull('read_at')->count());
        $totalPosts = $cache->remember('dashboard.total_posts', $cacheTtl, fn () => Post::count());
        $publishedPosts = $cache->remember('dashboard.published_posts', $cacheTtl, fn () => Post::where('is_published', true)->count());
        $totalTestimonials = $cache->remember('dashboard.total_testimonials', $cacheTtl, fn () => Testimonial::count());

        // Latest messages are always fresh (user expects real-time)
        $latestMessages = ContactMessage::latest()->take(5)->get();

        // Aggregate queries — cached
        $projectsByCategory = $cache->remember('dashboard.projects_by_category', $cacheTtl, fn () => Project::selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
        );

        $techByCategory = $cache->remember('dashboard.tech_by_category', $cacheTtl, fn () => Technology::selectRaw('category, count(*) as total')
            ->where('is_active', true)
            ->groupBy('category')
            ->pluck('total', 'category')
        );

        // Recent projects — cached with eager loading
        $recentProjects = $cache->remember('dashboard.recent_projects', $cacheTtl, fn () => Project::with('technologies')
            ->latest()
            ->take(5)
            ->get(['id', 'name', 'slug', 'category', 'created_at'])
        );

        // Activity log — latest admin actions
        $activityLog = $cache->remember('dashboard.activity_log', 30, fn () => \App\Models\ActivityLog::latest()->take(10)->get()
        );

        return Inertia::render('Dashboard', [
            'stats' => [
                'active_projects' => $activeProjects,
                'total_projects' => $totalProjects,
                'active_technologies' => $activeTechnologies,
                'total_technologies' => $totalTechnologies,
                'pending_messages' => $pendingMessages,
                'unread_messages' => $unreadMessages,
                'total_posts' => $totalPosts,
                'published_posts' => $publishedPosts,
                'total_testimonials' => $totalTestimonials,
                'projects_by_category' => $projectsByCategory,
                'tech_by_category' => $techByCategory,
            ],
            'recent_projects' => $recentProjects,
            'latest_messages' => $latestMessages,
            'activity_log' => $activityLog,
        ]);
    }
}
