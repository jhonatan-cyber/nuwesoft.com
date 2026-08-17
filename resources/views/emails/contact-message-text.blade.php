{{ __('mail.contact.title') }}

{{ __('mail.contact.name') }}: {{ $contactMessage->name }}
{{ __('mail.contact.email') }}: {{ $contactMessage->email }}

{{ __('mail.contact.message') }}:
{{ $contactMessage->message }}

{{ __('mail.contact.footer', ['date' => $contactMessage->created_at->format('d/m/Y H:i')]) }}
