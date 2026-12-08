<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactMessageControllerTest extends TestCase
{
    use RefreshDatabase;

    // --- Store Tests ---

    public function test_can_submit_contact_message(): void
    {
        $response = $this->postJson(route('contacto.store'), [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'message' => 'Hello, I need help with a project.',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('contact_messages', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'message' => 'Hello, I need help with a project.',
            'is_read' => false,
        ]);
    }

    public function test_name_is_required(): void
    {
        $response = $this->postJson(route('contacto.store'), [
            'email' => 'john@example.com',
            'message' => 'Hello',
        ]);

        $response->assertJsonValidationErrors('name');
    }

    public function test_email_is_required(): void
    {
        $response = $this->postJson(route('contacto.store'), [
            'name' => 'John Doe',
            'message' => 'Hello',
        ]);

        $response->assertJsonValidationErrors('email');
    }

    public function test_email_must_be_valid(): void
    {
        $response = $this->postJson(route('contacto.store'), [
            'name' => 'John Doe',
            'email' => 'not-an-email',
            'message' => 'Hello',
        ]);

        $response->assertJsonValidationErrors('email');
    }

    public function test_message_is_required(): void
    {
        $response = $this->postJson(route('contacto.store'), [
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ]);

        $response->assertJsonValidationErrors('message');
    }

    public function test_name_must_not_exceed_255_characters(): void
    {
        $response = $this->postJson(route('contacto.store'), [
            'name' => str_repeat('a', 256),
            'email' => 'john@example.com',
            'message' => 'Hello',
        ]);

        $response->assertJsonValidationErrors('name');
    }

    public function test_email_must_not_exceed_255_characters(): void
    {
        $response = $this->postJson(route('contacto.store'), [
            'name' => 'John Doe',
            'email' => str_repeat('a', 245) . '@example.com',
            'message' => 'Hello',
        ]);

        $response->assertJsonValidationErrors('email');
    }

    public function test_message_must_not_exceed_5000_characters(): void
    {
        $response = $this->postJson(route('contacto.store'), [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'message' => str_repeat('a', 5001),
        ]);

        $response->assertJsonValidationErrors('message');
    }

    public function test_new_message_defaults_to_unread(): void
    {
        $this->postJson(route('contacto.store'), [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'message' => 'Hello',
        ]);

        $message = ContactMessage::first();
        $this->assertFalse($message->is_read);
    }

    public function test_store_returns_success_response(): void
    {
        $response = $this->postJson(route('contacto.store'), [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'message' => 'Hello',
        ]);

        $response->assertCreated();
    }
}
