<?php

namespace App\Jobs;

use App\Models\Post;
use App\Models\Subscriber;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class BulkNotifySubscribers implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 120;

    public function __construct(
        public Post $post,
    ) {
        $this->onQueue('emails');
    }

    public function handle(): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $subscribers = Subscriber::active()->get();

        if ($subscribers->isEmpty()) {
            Log::info('No active subscribers to notify', ['post' => $this->post->title]);
            return;
        }

        foreach ($subscribers as $subscriber) {
            // Create tracking record
            $emailNotification = \App\Models\EmailNotification::create([
                'post_id' => $this->post->id,
                'subscriber_id' => $subscriber->id,
                'status' => 'queued',
            ]);

            // Dispatch individual email job with delay between each
            SendNewsletterEmail::dispatch(
                $this->post,
                $subscriber,
                $emailNotification->id,
            );
        }

        Log::info('Bulk newsletter dispatch complete', [
            'post' => $this->post->title,
            'subscribers_queued' => $subscribers->count(),
        ]);
    }
}
