<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\Subscriber;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmailNotificationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'post_id' => Post::factory(),
            'subscriber_id' => Subscriber::factory(),
            'status' => 'queued',
            'sent_at' => null,
            'error_message' => null,
        ];
    }

    public function sent(): static
    {
        return $this->state(fn () => [
            'status' => 'sent',
            'sent_at' => now()->subMinutes(rand(1, 60)),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn () => [
            'status' => 'failed',
            'error_message' => 'SMTP connection timed out',
        ]);
    }

    public function queued(): static
    {
        return $this->state(fn () => [
            'status' => 'queued',
        ]);
    }
}
