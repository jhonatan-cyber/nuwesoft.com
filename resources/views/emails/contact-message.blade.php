<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('mail.contact.title') }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f4f4f5; margin: 0; padding: 24px; }
        .card { max-width: 560px; margin: 0 auto; background: #ffffff; border: 4px solid #0a0a0b; box-shadow: 8px 8px 0 rgba(0, 0, 0, 0.9); padding: 32px; }
        h1 { font-size: 20px; text-transform: uppercase; letter-spacing: 0.05em; margin: 0 0 24px; }
        .field { margin-bottom: 20px; }
        .label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.15em; color: #71717a; margin-bottom: 4px; }
        .value { font-size: 15px; font-weight: 600; color: #18181b; white-space: pre-wrap; }
        .footer { margin-top: 28px; padding-top: 16px; border-top: 2px solid #e4e4e7; font-size: 12px; color: #71717a; }
    </style>
</head>
<body>
    <div class="card">
        <h1>{{ __('mail.contact.title') }}</h1>

        <div class="field">
            <div class="label">{{ __('mail.contact.name') }}</div>
            <div class="value">{{ $contactMessage->name }}</div>
        </div>

        <div class="field">
            <div class="label">{{ __('mail.contact.email') }}</div>
            <div class="value"><a href="mailto:{{ $contactMessage->email }}">{{ $contactMessage->email }}</a></div>
        </div>

        <div class="field">
            <div class="label">{{ __('mail.contact.message') }}</div>
            <div class="value">{{ $contactMessage->message }}</div>
        </div>

        <div class="footer">
            {{ __('mail.contact.footer', ['date' => $contactMessage->created_at->format('d/m/Y H:i')]) }}
        </div>
    </div>
</body>
</html>
