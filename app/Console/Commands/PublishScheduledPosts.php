<?php

namespace App\Console\Commands;

use App\Jobs\BulkNotifySubscribers;
use App\Models\Post;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class PublishScheduledPosts extends Command
{
    protected $signature = 'posts:publish-scheduled';
    protected $description = 'Publish posts whose publish_at time has passed';

    public function handle(): int
    {
        $posts = Post::where('is_published', true)
            ->whereNotNull('publish_at')
            ->where('publish_at', '<=', now())
            ->get();

        if ($posts->isEmpty()) {
            $this->info('No scheduled posts to publish.');
            return self::SUCCESS;
        }

        foreach ($posts as $post) {
            // Clear publish_at — post is now live
            $post->update(['publish_at' => null]);
            $this->info("Published: {$post->title}");

            // Dispatch async notification job (no blocking)
            BulkNotifySubscribers::dispatch($post);

            Log::info('Scheduled post auto-published', [
                'post' => $post->title,
            ]);
        }

        $this->info("{$posts->count()} post(s) published successfully.");
        return self::SUCCESS;
    }
}
