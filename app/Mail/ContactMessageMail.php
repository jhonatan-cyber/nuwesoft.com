<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactMessageMail extends Mailable
{
    use SerializesModels;

    /**
     * Create a new message instance.
     *
     * El locale se captura en el request (SendContactNotification lo pasa): el
     * envío va a la cola (otro proceso), así que sin esto el asunto y la vista
     * se renderizarían en el locale por defecto del worker.
     */
    public function __construct(public ContactMessage $contactMessage, ?string $locale = null)
    {
        $this->locale = $locale ?? app()->getLocale();
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('mail.contact.subject', ['name' => $this->contactMessage->name]),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.contact-message',
            text: 'emails.contact-message-text',
        );
    }
}
