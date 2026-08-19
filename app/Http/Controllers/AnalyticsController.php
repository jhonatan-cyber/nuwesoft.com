<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Technology;
use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\Testimonial;
use App\Models\Subscriber;
use Illuminate\Support\Facades\DB;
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
        $totalViews = Post::sum('views_count');
        $totalSubscribers = Subscriber::count();
        $activeSubscribers = Subscriber::active()->count();

        // Projects by category
        $projectsByCategory = Project::selectRaw('category, count(*) as count')
            ->groupBy('category')
            ->pluck('count', 'category')
            ->toArray();

        // Messages by month (last 12 months)
        $messagesByMonth = $this->getMonthlyCounts(ContactMessage::class, 'created_at', 12);

        // Posts by month (last 12 months)
        $postsByMonth = $this->getMonthlyCounts(Post::class, 'created_at', 12);

        // Subscriber growth (last 12 months)
        $subscriberGrowth = $this->getMonthlyCounts(Subscriber::class, 'created_at', 12);

        // Top technologies by usage in projects
        $topTechnologies = Technology::withCount('projects')
            ->orderByDesc('projects_count')
            ->limit(10)
            ->get(['id', 'name', 'category', 'projects_count']);

        // Post views by post (top 10)
        $topPosts = Post::where('views_count', '>', 0)
            ->orderByDesc('views_count')
            ->limit(10)
            ->get(['id', 'title', 'views_count', 'created_at']);

        // Email delivery stats
        $emailStats = [
            'sent' => \App\Models\EmailNotification::sent()->count(),
            'failed' => \App\Models\EmailNotification::failed()->count(),
        ];

        // Messages by day of week
        $messagesByDayOfWeek = ContactMessage::selectRaw('
                CASE CAST(strftime("%w", created_at) AS INTEGER)
                    WHEN 0 THEN "Sun"
                    WHEN 1 THEN "Mon"
                    WHEN 2 THEN "Tue"
                    WHEN 3 THEN "Wed"
                    WHEN 4 THEN "Thu"
                    WHEN 5 THEN "Fri"
                    WHEN 6 THEN "Sat"
                END as day_name,
                strftime("%w", created_at) as day_num,
                count(*) as count
            ')
            ->groupBy('day_name', 'day_num')
            ->orderBy('day_num')
            ->pluck('count', 'day_name')
            ->toArray();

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
                'total_subscribers' => $totalSubscribers,
                'active_subscribers' => $activeSubscribers,
            ],
            'charts' => [
                'projects_by_category' => $projectsByCategory,
                'messages_by_month' => $messagesByMonth,
                'posts_by_month' => $postsByMonth,
                'subscriber_growth' => $subscriberGrowth,
                'projects_by_month' => $this->getMonthlyCounts(Project::class, 'created_at', 12),
                'top_technologies' => $topTechnologies,
                'top_posts' => $topPosts,
                'messages_by_day_of_week' => $messagesByDayOfWeek,
                'email_stats' => $emailStats,
            ],
            'recentMessages' => ContactMessage::latest()->limit(5)->get(['id', 'name', 'email', 'message', 'is_read', 'created_at']),
        ]);
    }

    private function getMonthlyCounts(string $model, string $column, int $months): array
    {
        $results = $model::selectRaw("strftime('%Y-%m', {$column}) as month, count(*) as count")
            ->where($column, '>=', now()->subMonths($months))
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('count', 'month')
            ->toArray();

        // Fill in missing months with 0
        $filled = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $month = now()->subMonths($i)->format('Y-m');
            $filled[$month] = $results[$month] ?? 0;
        }

        return $filled;
    }
}
