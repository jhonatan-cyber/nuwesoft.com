<?php

namespace App\Jobs;

use App\Mail\ContactMessageMail;
use App\Models\ContactMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendContactNotification implements ShouldQueue
{
    use Queueable;

    /**
     * Número máximo de intentos antes de marcar el job como fallido.
     */
    public int $tries = 3;

    /**
     * Locale del request en el momento del dispatch, para que el worker
     * (otro proceso) renderice el email en el idioma del usuario.
     */
    public string $locale;

    public function __construct(
        public ContactMessage $contactMessage,
        ?string $locale = null,
    ) {
        $this->locale = $locale ?? (string) app()->getLocale();
    }

    /**
     * Backoff exponencial en segundos por reintento: 10s → 30s.
     */
    public function backoff(): array
    {
        return [10, 30];
    }

    public function handle(): void
    {
        $mailable = new ContactMessageMail($this->contactMessage, $this->locale);

        Mail::to(config('mail.contact_notification_email'))->send($mailable);
    }

    public function failed(Throwable $e): void
    {
        Log::error('Falló la notificación de contacto ('.$this->contactMessage->id.'): '.$e->getMessage());
    }
}
