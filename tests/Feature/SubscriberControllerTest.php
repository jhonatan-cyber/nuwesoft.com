<?php

namespace Tests\Feature;

use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriberControllerTest extends TestCase
{
    use RefreshDatabase;

    // --- Subscribe Tests ---

    public function test_anyone_can_subscribe(): void
    {
        $response = $this->post(route('subscriber.store'), [
            'email' => 'newsubscriber@example.com',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('subscribers', [
            'email' => 'newsubscriber@example.com',
            'is_active' => true,
        ]);
    }

    public function test_subscribe_requires_valid_email(): void
    {
        $response = $this->post(route('subscriber.store'), [
            'email' => 'not-an-email',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_subscribe_requires_email(): void
    {
        $response = $this->post(route('subscriber.store'), []);

        $response->assertSessionHasErrors('email');
    }

    public function test_duplicate_email_is_handled_gracefully(): void
    {
        Subscriber::factory()->create(['email' => 'existing@example.com']);

        $response = $this->post(route('subscriber.store'), [
            'email' => 'existing@example.com',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('subscribers', 1);
    }

    public function test_resubscribed_user_becomes_active(): void
    {
        $subscriber = Subscriber::factory()->create([
            'email' => 'resub@example.com',
            'is_active' => false,
        ]);

        $this->post(route('subscriber.store'), [
            'email' => 'resub@example.com',
        ]);

        $subscriber->refresh();
        $this->assertTrue($subscriber->is_active);
    }

    public function test_token_is_auto_generated(): void
    {
        $subscriber = Subscriber::factory()->create(['token' => null]);

        $this->assertNotEmpty($subscriber->token);
    }

    // --- Unsubscribe Tests ---

    public function test_unsubscribe_page_can_be_rendered(): void
    {
        $subscriber = Subscriber::factory()->create();

        $response = $this->get(route('subscriber.unsubscribe', $subscriber->token));

        $response->assertOk();
    }

    public function test_unsubscribe_confirm_deactivates_subscriber(): void
    {
        $subscriber = Subscriber::factory()->create(['is_active' => true]);

        $response = $this->post(route('subscriber.unsubscribe.confirm', $subscriber->token));

        $response->assertRedirect();
        $subscriber->refresh();
        $this->assertFalse($subscriber->is_active);
        $this->assertNotNull($subscriber->unsubscribed_at);
    }

    public function test_invalid_token_returns_404(): void
    {
        $response = $this->get(route('subscriber.unsubscribe', 'invalid-token'));

        $response->assertNotFound();
    }

    // --- Dashboard Tests ---

    public function test_unauthenticated_user_cannot_access_subscribers(): void
    {
        $response = $this->get(route('subscribers.index'));

        $response->assertRedirect();
    }

    public function test_authenticated_user_can_access_subscribers(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->get(route('subscribers.index'));

        $response->assertOk();
    }

    public function test_authenticated_user_can_delete_subscriber(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $subscriber = Subscriber::factory()->create();

        $response = $this->actingAs($user)->delete(route('subscribers.destroy', $subscriber->id));

        $response->assertRedirect();
        $this->assertDatabaseMissing('subscribers', ['id' => $subscriber->id]);
    }

    public function test_authenticated_user_can_toggle_subscriber(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $subscriber = Subscriber::factory()->create(['is_active' => true]);

        $response = $this->actingAs($user)->patch(route('subscribers.toggle', $subscriber->id));

        $response->assertRedirect();
        $subscriber->refresh();
        $this->assertFalse($subscriber->is_active);
    }

    public function test_subscribers_are_paginated(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Subscriber::factory()->count(25)->create();

        $response = $this->actingAs($user)->get(route('subscribers.index'));

        $response->assertOk();
    }
}
