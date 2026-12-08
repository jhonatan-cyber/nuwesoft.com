<?php

namespace App\Http\Controllers;

use App\Models\EmailNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class EmailNotificationController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 20);

        $notifications = EmailNotification::with(['post', 'subscriber'])
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        // Stats for the page header
        $stats = [
            'total' => EmailNotification::count(),
            'sent' => EmailNotification::sent()->count(),
            'failed' => EmailNotification::failed()->count(),
            'queued' => EmailNotification::pending()->count(),
            'success_rate' => EmailNotification::count() > 0
                ? round((EmailNotification::sent()->count() / EmailNotification::count()) * 100, 1)
                : 0,
        ];

        // Notifications by post (for chart)
        $byPost = EmailNotification::select('post_id', 'status', DB::raw('count(*) as count'))
            ->groupBy('post_id', 'status')
            ->with('post:id,title')
            ->get()
            ->groupBy('post_id')
            ->map(fn ($group) => [
                'post' => $group->first()->post,
                'sent' => $group->where('status', 'sent')->sum('count'),
                'failed' => $group->where('status', 'failed')->sum('count'),
                'queued' => $group->where('status', 'queued')->sum('count'),
            ])
            ->values();

        // Recent failed emails for debugging
        $recentFailures = EmailNotification::failed()
            ->with(['post:id,title', 'subscriber:id,email'])
            ->latest()
            ->limit(10)
            ->get();

        return Inertia::render('Dashboard/EmailNotifications/Index', [
            'notifications' => $notifications,
            'stats' => $stats,
            'byPost' => $byPost,
            'recentFailures' => $recentFailures,
        ]);
    }

    public function retry(Request $request, EmailNotification $notification)
    {
        if ($notification->status !== 'failed') {
            return back()->with('error', 'Only failed notifications can be retried.');
        }

        $notification->update([
            'status' => 'queued',
            'error_message' => null,
        ]);

        \App\Jobs\SendNewsletterEmail::dispatch(
            $notification->post,
            $notification->subscriber,
            $notification->id,
        );

        return back()->with('success', 'Email retry queued.');
    }

    public function retryAll(Request $request)
    {
        $failed = EmailNotification::failed()->get();

        foreach ($failed as $notification) {
            $notification->update([
                'status' => 'queued',
                'error_message' => null,
            ]);

            \App\Jobs\SendNewsletterEmail::dispatch(
                $notification->post,
                $notification->subscriber,
                $notification->id,
            );
        }

        return back()->with('success', "{$failed->count()} emails queued for retry.");
    }
}
