<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Technology;
use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\Testimonial;
use Inertia\Inertia;

class AnalyticsController extends Controller
{
    public function index()
    {
        $totalProjects = Project::count();
        $activeProjects = Project::where('is_active', true)->count();
        $totalTechnologies = Technology::count();
        $activeTechnologies = Technology::where('is_active', true)->count();
        $totalMessages = ContactMessage::count();
        $unreadMessages = ContactMessage::where('is_read', false)->count();
        $totalPosts = Post::count();
        $publishedPosts = Post::where('is_published', true)->count();
        $totalTestimonials = Testimonial::count();
        $activeTestimonials = Testimonial::where('is_active', true)->count();

        // Projects by category
        $projectsByCategory = Project::selectRaw('category, count(*) as count')
            ->groupBy('category')
            ->pluck('count', 'category')
            ->toArray();

        // Messages by month (last 12 months)
        $messagesByMonth = ContactMessage::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, count(*) as count")
            ->where('created_at', '>=', now()->subMonths(12))
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('count', 'month')
            ->toArray();

        // Projects created by month (last 12 months)
        $projectsByMonth = Project::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, count(*) as count")
            ->where('created_at', '>=', now()->subMonths(12))
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('count', 'month')
            ->toArray();

        // Top technologies by usage in projects
        $topTechnologies = Technology::withCount('projects')
            ->orderByDesc('projects_count')
            ->limit(10)
            ->get(['id', 'name', 'category', 'projects_count']);

        // Recent messages
        $recentMessages = ContactMessage::latest()
            ->limit(5)
            ->get(['id', 'name', 'email', 'message', 'is_read', 'created_at']);

        // Post views
        $totalViews = Post::sum('views_count');

        return Inertia::render('Dashboard/Analytics/Index', [
            'stats' => [
                'total_projects' => $totalProjects,
                'active_projects' => $activeProjects,
                'total_technologies' => $totalTechnologies,
                'active_technologies' => $activeTechnologies,
                'total_messages' => $totalMessages,
                'unread_messages' => $unreadMessages,
                'total_posts' => $totalPosts,
                'published_posts' => $publishedPosts,
                'total_testimonials' => $totalTestimonials,
                'active_testimonials' => $activeTestimonials,
                'total_views' => $totalViews,
            ],
            'charts' => [
                'projects_by_category' => $projectsByCategory,
                'messages_by_month' => $messagesByMonth,
                'projects_by_month' => $projectsByMonth,
                'top_technologies' => $topTechnologies,
            ],
            'recentMessages' => $recentMessages,
        ]);
    }
}
