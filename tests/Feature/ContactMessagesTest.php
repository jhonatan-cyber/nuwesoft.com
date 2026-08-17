<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContactMessagesTest extends TestCase
{
    use RefreshDatabase;

    private function createMessage(array $attributes = []): ContactMessage
    {
        return ContactMessage::create(array_merge([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'message' => 'Hola, quiero un proyecto.',
        ], $attributes));
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('contact-messages.index'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_the_inbox(): void
    {
        $user = User::factory()->create();
        $this->createMessage();

        $response = $this->actingAs($user)->get(route('contact-messages.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/ContactMessages/Index')
            ->has('messages.data', 1)
            ->where('stats.total', 1)
            ->where('stats.unread', 1));
    }

    public function test_inbox_can_be_filtered_by_unread(): void
    {
        $user = User::factory()->create();
        $this->createMessage();
        $this->createMessage(['name' => 'Read User', 'read_at' => now()]);

        $response = $this->actingAs($user)->get(route('contact-messages.index', ['filter' => 'unread']));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->where('filter', 'unread')
            ->has('messages.data', 1)
            ->where('messages.data.0.name', 'John Doe'));
    }

    public function test_message_can_be_marked_as_read(): void
    {
        $user = User::factory()->create();
        $message = $this->createMessage();

        $response = $this->actingAs($user)->patch(route('contact-messages.mark-read', $message));

        $response->assertRedirect();
        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_message_can_be_marked_as_unread(): void
    {
        $user = User::factory()->create();
        $message = $this->createMessage(['read_at' => now()]);

        $response = $this->actingAs($user)->patch(route('contact-messages.mark-unread', $message));

        $response->assertRedirect();
        $this->assertNull($message->fresh()->read_at);
    }

    public function test_message_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $message = $this->createMessage();

        $response = $this->actingAs($user)->delete(route('contact-messages.destroy', $message));

        $response->assertRedirect();
        $this->assertDatabaseMissing('contact_messages', ['id' => $message->id]);
    }
}
