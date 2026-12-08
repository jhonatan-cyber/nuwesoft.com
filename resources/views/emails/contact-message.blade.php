<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Contact Message</title>
    <style>
        body { font-family: 'Space Grotesk', system-ui, sans-serif; background: #000; color: #fff; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 0 auto; padding: 40px 20px; }
        .header { background: #6366f1; padding: 30px; text-align: center; border: 4px solid #fff; }
        .header h1 { margin: 0; font-size: 24px; text-transform: uppercase; letter-spacing: 2px; }
        .content { background: #111; border: 2px solid #333; padding: 30px; margin-top: 20px; }
        .field { margin-bottom: 20px; }
        .field label { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: 2px; color: #888; margin-bottom: 5px; font-weight: bold; }
        .field p { margin: 0; font-size: 16px; color: #fff; line-height: 1.6; }
        .message-box { background: #1a1a1a; border-left: 4px solid #f472b6; padding: 15px; margin-top: 10px; }
        .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📬 New Contact Message</h1>
        </div>
        <div class="content">
            <div class="field">
                <label>From</label>
                <p>{{ $message->name }}</p>
            </div>
            <div class="field">
                <label>Email</label>
                <p><a href="mailto:{{ $message->email }}" style="color: #818cf8;">{{ $message->email }}</a></p>
            </div>
            <div class="field">
                <label>Date</label>
                <p>{{ $message->created_at->format('F j, Y \a\t g:i A') }}</p>
            </div>
            <div class="field">
                <label>Message</label>
                <div class="message-box">
                    <p>{{ $message->message }}</p>
                </div>
            </div>
        </div>
        <div class="footer">
            NUWESOFT Engineering &bull; Automated Notification
        </div>
    </div>
</body>
</html>
