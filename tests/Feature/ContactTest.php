<?php

namespace Tests\Feature;

use App\Jobs\SendContactNotification;
use App\Mail\ContactMessageMail;
use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_message_is_stored_and_notification_is_queued(): void
    {
        Queue::fake();

        $response = $this->from('/contacto')->post('/contacto', [
            'nombre' => 'John Doe',
            'email' => 'john@example.com',
            'mensaje' => 'Hola, quiero un proyecto.',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect('/contacto');

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'message' => 'Hola, quiero un proyecto.',
        ]);

        Queue::assertPushed(SendContactNotification::class, function ($job) {
            return $job->contactMessage->name === 'John Doe';
        });
    }

    public function test_contact_notification_job_has_retries_and_backoff(): void
    {
        Queue::fake();

        $this->from('/contacto')->post('/contacto', [
            'nombre' => 'Jane Doe',
            'email' => 'jane@example.com',
            'mensaje' => 'Hola',
        ])->assertSessionHasNoErrors();

        Queue::assertPushed(SendContactNotification::class, function ($job) {
            return $job->tries === 3
                && $job->backoff() === [10, 30]
                && $job->locale === 'en'
                && $job->contactMessage->name === 'Jane Doe';
        });
    }

    public function test_queued_notification_is_processed_by_the_array_mailer(): void
    {
        // MAIL_MAILER=array + QUEUE_CONNECTION=sync (phpunit.xml): el job que se
        // dispara se procesa inline y el mensaje termina en el transporte array.
        config(['mail.default' => 'array', 'queue.default' => 'sync']);

        $this->from('/contacto')->post('/contacto', [
            'nombre' => 'Jane Doe',
            'email' => 'jane@example.com',
            'mensaje' => 'Quiero cotizar',
        ])->assertSessionHasNoErrors();

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);

        // toString() serializa headers (asunto) + cuerpo del mensaje renderizado.
        $rendered = $messages[0]->toString();
        $this->assertStringContainsString('New contact message: Jane Doe', $rendered);
        $this->assertStringContainsString('Jane Doe', $rendered);
    }

    public function test_mailable_renders_both_html_and_plain_text(): void
    {
        $message = ContactMessage::create([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'message' => 'Quiero cotizar',
        ]);

        $mail = new ContactMessageMail($message);

        // HTML: render() devuelve la vista principal renderizada.
        $html = $mail->render();
        $this->assertStringContainsString('<h1>New contact message</h1>', $html);
        $this->assertStringContainsString('Jane Doe', $html);
        $this->assertStringContainsString('mailto:jane@example.com', $html);

        // Texto plano: el transporte array serializa el multipart/alternative con
        // ambas partes (HTML y texto). "Name: Jane Doe" solo existe en la parte
        // de texto — es la prueba de que la vista text se renderizó.
        // Los soft-breaks quoted-printable (= CRLF) se quitan para que las
        // aserciones no dependan del punto exacto de corte de línea.
        config(['mail.default' => 'array', 'queue.default' => 'sync']);
        Mail::to('notify@nuwesoft.com')->queue($mail);

        $rendered = str_replace(
            "=\r\n",
            '',
            Mail::mailer('array')->getSymfonyTransport()->messages()[0]->toString(),
        );
        $this->assertStringContainsString('Name: Jane Doe', $rendered);
        $this->assertStringContainsString('Quiero cotizar', $rendered);
        $this->assertStringContainsString('via nuwesoft.com', $rendered);
        $this->assertStringContainsString('<h1>New contact message</h1>', $rendered);
    }

    public function test_flash_and_mail_follow_the_locale_cookie(): void
    {
        Queue::fake();

        // Español: la cookie `locale` (escrita por los switchers vía
        // document.cookie, sin cifrar) debe traducir el flash message y el
        // asunto del email en el servidor.
        $this->withUnencryptedCookie('locale', 'es')->from('/contacto')->post('/contacto', [
            'nombre' => 'John Doe',
            'email' => 'john@example.com',
            'mensaje' => 'Hola',
        ])->assertSessionHas('success', 'Mensaje enviado correctamente. ¡Te responderemos en menos de 24 horas!');

        Queue::assertPushed(SendContactNotification::class, function ($job) {
            return $job->locale === 'es'
                && (new ContactMessageMail($job->contactMessage, $job->locale))
                    ->envelope()->subject === 'Nuevo mensaje de contacto: John Doe';
        });

        // Inglés: la cookie del test client persiste entre requests del mismo
        // test, así que enviamos la cookie 'en' explícitamente (sin cifrar).
        $this->withUnencryptedCookie('locale', 'en')->from('/contacto')->post('/contacto', [
            'nombre' => 'John Doe',
            'email' => 'john@example.com',
            'mensaje' => 'Hi',
        ])->assertSessionHas('success', 'Message sent successfully. We will get back to you within 24 hours!');

        Queue::assertPushed(SendContactNotification::class, function ($job) {
            return $job->locale === 'en'
                && (new ContactMessageMail($job->contactMessage, $job->locale))
                    ->envelope()->subject === 'New contact message: John Doe';
        });
    }

    public function test_failing_job_is_released_for_retry_with_backoff(): void
    {
        // Cola real (database): si el envío falla, el job se LIBERA para
        // reintento (tries=3) con available_at en el futuro (backoff 10s).
        config(['queue.default' => 'database']);

        $message = ContactMessage::create([
            'name' => 'Retry Test',
            'email' => 'retry@test.dev',
            'message' => 'Hola',
        ]);
        SendContactNotification::dispatch($message);

        $this->assertDatabaseCount('jobs', 1);

        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('SMTP caído'));

        $this->artisan('queue:work', ['--once' => true]);

        $row = DB::table('jobs')->first();
        $this->assertNotNull($row, 'El job debe permanecer en la cola para reintentar.');
        $this->assertSame(1, (int) $row->attempts);
        $this->assertGreaterThan(time(), (int) $row->available_at, 'El reintento debe esperar el backoff.');
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    public function test_failing_job_lands_in_failed_jobs_when_retries_are_exhausted(): void
    {
        config(['queue.default' => 'database']);

        $message = ContactMessage::create([
            'name' => 'Fail Test',
            'email' => 'fail@test.dev',
            'message' => 'Hola',
        ]);
        $job = new SendContactNotification($message);
        $job->tries = 1; // agotar los reintentos en una sola pasada
        dispatch($job);

        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('SMTP caído'));

        $this->artisan('queue:work', ['--once' => true]);

        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 1);

        $payload = json_decode(DB::table('failed_jobs')->value('payload'), true);
        $this->assertSame(SendContactNotification::class, $payload['displayName']);
        $this->assertStringContainsString('SMTP caído', DB::table('failed_jobs')->value('exception'));
    }

    public function test_contact_message_requires_valid_fields(): void
    {
        Queue::fake();

        $response = $this->post('/contacto', [
            'nombre' => '',
            'email' => 'not-an-email',
            'mensaje' => '',
        ]);

        $response->assertSessionHasErrors(['nombre', 'email', 'mensaje']);
        $this->assertDatabaseCount('contact_messages', 0);
        Queue::assertNothingPushed();
    }
}
