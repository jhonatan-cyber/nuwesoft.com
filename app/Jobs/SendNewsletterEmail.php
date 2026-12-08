<?php

namespace App\Jobs;

use App\Mail\NewPostPublished;
use App\Models\Post;
use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendNewsletterEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;
    public int $maxExceptions = 2;
    public int $timeout = 30;

    public function __construct(
        public Post $post,
        public Subscriber $subscriber,
        public string $notificationId,
    ) {
        $this->onQueue('emails');
    }

    public function handle(): void
    {
        $emailNotification = \App\Models\EmailNotification::find($this->notificationId);

        if (!$emailNotification || $emailNotification->status === 'sent') {
            return;
        }

        try {
            Mail::to($this->subscriber->email)->send(
                new NewPostPublished($this->post, $this->subscriber)
            );

            $emailNotification->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);

            Log::info('Newsletter email sent', [
                'subscriber' => $this->subscriber->email,
                'post' => $this->post->title,
            ]);
        } catch (\Exception $e) {
            $emailNotification->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            Log::error('Failed to send newsletter email', [
                'subscriber' => $this->subscriber->email,
                'post' => $this->post->title,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public function failed(\Throwable $exception): void
    {
        $emailNotification = \App\Models\EmailNotification::find($this->notificationId);

        if ($emailNotification) {
            $emailNotification->update([
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
            ]);
        }

        Log::error('Newsletter email job permanently failed', [
            'subscriber' => $this->subscriber->email,
            'post' => $this->post->title,
            'error' => $exception->getMessage(),
        ]);
    }
}
