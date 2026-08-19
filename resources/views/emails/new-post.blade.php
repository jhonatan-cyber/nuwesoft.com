<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $post->title }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #000; font-family: 'Helvetica Neue', Arial, sans-serif;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #000; padding: 40px 20px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="max-width: 600px; width: 100%;">
                    <!-- Header -->
                    <tr>
                        <td style="padding: 0 0 40px 0;">
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="font-size: 14px; font-weight: 900; letter-spacing: 0.2em; text-transform: uppercase; color: #eab308;">
                                        NUWESOFT
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Title Banner -->
                    <tr>
                        <td style="background-color: #eab308; padding: 30px; border: 4px solid #fff;">
                            <p style="margin: 0 0 8px 0; font-size: 11px; font-weight: 900; letter-spacing: 0.2em; text-transform: uppercase; color: #000; opacity: 0.6;">
                                NEW ON THE BLOG
                            </p>
                            <h1 style="margin: 0; font-size: 28px; font-weight: 900; text-transform: uppercase; letter-spacing: -0.02em; color: #000; line-height: 1.1;">
                                {{ $post->title }}
                            </h1>
                        </td>
                    </tr>

                    <!-- Cover Image -->
                    @if($post->cover_image)
                    <tr>
                        <td style="padding: 0; border-left: 4px solid #fff; border-right: 4px solid #fff;">
                            <img
                                src="{{ $post->cover_image }}"
                                alt="{{ $post->title }}"
                                style="width: 100%; height: auto; display: block; border-bottom: 4px solid #fff;"
                            >
                        </td>
                    </tr>
                    @endif

                    <!-- Meta -->
                    <tr>
                        <td style="padding: 24px 0; border-left: 4px solid #fff; border-right: 4px solid #fff; padding-left: 24px; padding-right: 24px;">
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td>
                                        <span style="display: inline-block; padding: 4px 12px; background-color: #ec4899; color: #fff; font-size: 10px; font-weight: 900; letter-spacing: 0.15em; text-transform: uppercase;">
                                            {{ $post->category }}
                                        </span>
                                        @if($post->is_featured)
                                        <span style="display: inline-block; padding: 4px 12px; background-color: #000; color: #eab308; font-size: 10px; font-weight: 900; letter-spacing: 0.15em; text-transform: uppercase; margin-left: 8px;">
                                            ★ FEATURED
                                        </span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding-top: 12px; font-size: 12px; font-weight: 900; letter-spacing: 0.15em; text-transform: uppercase; color: #666;">
                                        {{ $post->created_at->format('M d, Y') }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Excerpt -->
                    @if($post->excerpt)
                    <tr>
                        <td style="padding: 0 24px 24px 24px; border-left: 4px solid #fff; border-right: 4px solid #fff;">
                            <p style="margin: 0; font-size: 16px; font-weight: 700; line-height: 1.5; color: #ccc; border-left: 4px solid #eab308; padding-left: 16px;">
                                {{ $post->excerpt }}
                            </p>
                        </td>
                    </tr>
                    @endif

                    <!-- Read More Button -->
                    <tr>
                        <td style="padding: 0 24px 40px 24px; border-left: 4px solid #fff; border-right: 4px solid #fff;">
                            <table cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="background-color: #fff; border: 4px solid #fff; padding: 16px 32px;">
                                        <a
                                            href="{{ url('/blog/' . $post->slug) }}"
                                            style="font-size: 14px; font-weight: 900; text-transform: uppercase; letter-spacing: 0.15em; color: #000; text-decoration: none;"
                                        >
                                            READ THE FULL POST →
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Divider -->
                    <tr>
                        <td style="padding: 0 24px; border-left: 4px solid #fff; border-right: 4px solid #fff;">
                            <div style="border-top: 3px solid #333;"></div>
                        </td>
                    </tr>

                    <!-- Unsubscribe -->
                    <tr>
                        <td style="padding: 24px; text-align: center; border-left: 4px solid #fff; border-right: 4px solid #fff; border-bottom: 4px solid #fff;">
                            <p style="margin: 0 0 8px 0; font-size: 11px; font-weight: 900; letter-spacing: 0.15em; text-transform: uppercase; color: #666;">
                                You received this because you subscribed to NUWESOFT blog.
                            </p>
                            <a
                                href="{{ $subscriber->getUnsubscribeUrl() }}"
                                style="font-size: 11px; font-weight: 900; letter-spacing: 0.15em; text-transform: uppercase; color: #ec4899; text-decoration: underline;"
                            >
                                UNSUBSCRIBE
                            </a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
