<?php

namespace Tests\Feature;

use App\Jobs\BulkNotifySubscribers;
use App\Jobs\SendNewsletterEmail;
use App\Models\EmailNotification;
use App\Models\Post;
use App\Models\Subscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SendNewsletterEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_notify_creates_email_notifications_for_all_active_subscribers(): void
    {
        $post = Post::factory()->published()->create();
        $subscribers = Subscriber::factory()->count(3)->create(['is_active' => true]);

        Queue::fake();

        $job = new BulkNotifySubscribers($post);
        $job->handle();

        $this->assertDatabaseCount('email_notifications', 3);
        $this->assertDatabaseHas('email_notifications', [
            'post_id' => $post->id,
            'status' => 'queued',
        ]);

        Queue::assertPushed(SendNewsletterEmail::class, 3);
    }

    public function test_bulk_notify_skips_inactive_subscribers(): void
    {
        $post = Post::factory()->published()->create();
        Subscriber::factory()->count(2)->create(['is_active' => true]);
        Subscriber::factory()->count(2)->create(['is_active' => false]);

        Queue::fake();

        $job = new BulkNotifySubscribers($post);
        $job->handle();

        $this->assertDatabaseCount('email_notifications', 2);
        Queue::assertPushed(SendNewsletterEmail::class, 2);
    }

    public function test_bulk_notify_handles_zero_subscribers(): void
    {
        $post = Post::factory()->published()->create();

        Queue::fake();

        $job = new BulkNotifySubscribers($post);
        $job->handle();

        $this->assertDatabaseCount('email_notifications', 0);
        Queue::assertPushed(SendNewsletterEmail::class, 0);
    }

    public function test_send_newsletter_email_job_uses_emails_queue(): void
    {
        $post = Post::factory()->published()->create();
        $subscriber = Subscriber::factory()->create();
        $notification = EmailNotification::factory()->create([
            'post_id' => $post->id,
            'subscriber_id' => $subscriber->id,
            'status' => 'queued',
        ]);

        $job = new SendNewsletterEmail($post, $subscriber, $notification->id);

        $this->assertEquals('emails', $job->queue);
        $this->assertEquals(3, $job->tries);
        $this->assertEquals(60, $job->backoff);
    }

    public function test_email_notification_model_scopes(): void
    {
        $post = Post::factory()->published()->create();
        $subscriber = Subscriber::factory()->create();

        EmailNotification::factory()->sent()->create(['post_id' => $post->id, 'subscriber_id' => $subscriber->id]);
        EmailNotification::factory()->failed()->create(['post_id' => $post->id, 'subscriber_id' => $subscriber->id]);
        EmailNotification::factory()->queued()->create(['post_id' => $post->id, 'subscriber_id' => $subscriber->id]);

        $this->assertEquals(1, EmailNotification::sent()->count());
        $this->assertEquals(1, EmailNotification::failed()->count());
        $this->assertEquals(1, EmailNotification::pending()->count());
    }
}
