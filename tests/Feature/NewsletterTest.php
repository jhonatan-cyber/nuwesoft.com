<?php

namespace Tests\Feature;

use App\Models\Subscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NewsletterTest extends TestCase
{
    use RefreshDatabase;

    public function test_subscription_creates_a_subscriber_and_flashes_success(): void
    {
        $response = $this->from('/blog')->post('/newsletter', [
            'email' => 'reader@example.com',
            'name' => 'Reader',
            'source' => 'blog',
        ]);

        $response->assertRedirect('/blog');
        $response->assertSessionHas('newsletter_success', '¡Gracias por suscribirte! Recibirás nuestras novedades.');

        $this->assertDatabaseHas('subscribers', [
            'email' => 'reader@example.com',
            'name' => 'Reader',
            'status' => 'active',
        ]);
    }

    public function test_newsletter_success_flash_is_shared_with_inertia(): void
    {
        $this->from('/blog')->post('/newsletter', ['email' => 'flash@example.com']);

        $this->get('/blog')->assertInertia(fn (Assert $page) => $page
            ->component('Blog')
            ->where('flash.newsletter_success', '¡Gracias por suscribirte! Recibirás nuestras novedades.')
        );
    }

    public function test_resubscribing_an_inactive_address_reactivates_it(): void
    {
        Subscriber::create([
            'email' => 'back@example.com',
            'status' => 'unsubscribed',
            'unsubscribed_at' => now()->subDay(),
            'subscribed_at' => now()->subMonth(),
        ]);

        $this->from('/blog')->post('/newsletter', ['email' => 'back@example.com'])
            ->assertSessionHas('newsletter_success', '¡Bienvenido de vuelta! Te suscribiste novamente.');

        $this->assertDatabaseHas('subscribers', [
            'email' => 'back@example.com',
            'status' => 'active',
            'unsubscribed_at' => null,
        ]);
    }

    public function test_unsubscribe_requires_a_valid_signature(): void
    {
        $subscriber = Subscriber::create([
            'email' => 'victim@example.com',
            'status' => 'active',
            'subscribed_at' => now(),
        ]);

        $this->get(route('newsletter.unsubscribe', ['email' => $subscriber->email]))
            ->assertStatus(403);

        $this->assertDatabaseHas('subscribers', [
            'id' => $subscriber->id,
            'status' => 'active',
        ]);
    }

    public function test_unsubscribe_signature_is_bound_to_the_email(): void
    {
        $victim = Subscriber::create([
            'email' => 'victim@example.com',
            'status' => 'active',
            'subscribed_at' => now(),
        ]);
        Subscriber::create([
            'email' => 'other@example.com',
            'status' => 'active',
            'subscribed_at' => now(),
        ]);

        $signedUrl = $victim->unsubscribeUrl();
        $tampered = preg_replace('/email=[^&]+/', 'email=' . urlencode('other@example.com'), $signedUrl);

        $this->get($tampered)->assertStatus(403);
        $this->assertDatabaseHas('subscribers', ['id' => $victim->id, 'status' => 'active']);
        $this->assertDatabaseHas('subscribers', ['email' => 'other@example.com', 'status' => 'active']);
    }

    public function test_a_signed_unsubscribe_link_unsubscribes_the_address(): void
    {
        $subscriber = Subscriber::create([
            'email' => 'leaving@example.com',
            'status' => 'active',
            'subscribed_at' => now(),
        ]);

        $url = $subscriber->unsubscribeUrl();
        $this->assertStringContainsString('signature=', $url);

        $this->get($url)
            ->assertRedirect('/')
            ->assertSessionHas('newsletter_success');

        $subscriber->refresh();
        $this->assertSame('unsubscribed', $subscriber->status);
        $this->assertNotNull($subscriber->unsubscribed_at);
    }

    public function test_a_signed_link_for_an_unknown_address_does_not_leak_subscribers(): void
    {
        $url = URL::signedRoute('newsletter.unsubscribe', ['email' => 'nobody@example.com']);

        $this->get($url)
            ->assertRedirect('/')
            ->assertSessionHas('newsletter_success');
    }

    public function test_a_signed_link_with_an_invalid_email_is_rejected(): void
    {
        $url = URL::signedRoute('newsletter.unsubscribe', ['email' => 'not-an-email']);

        $this->get($url)
            ->assertRedirect('/')
            ->assertSessionHas('error', 'Enlace de desuscripción inválido.');
    }
}
