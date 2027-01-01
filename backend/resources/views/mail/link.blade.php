<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>{{ $button }}</title>
</head>
<body style="margin: 0; padding: 32px 16px; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif; font-size: 16px; line-height: 1.5;">
    <div style="max-width: 480px; margin: 0 auto;">
        <p style="margin: 0 0 24px; font-weight: 600;">{{ config('app.name') }}</p>
        <p style="margin: 0 0 16px;">Hello,</p>
        <p style="margin: 0 0 24px;">{{ $intro }}</p>
        <p style="margin: 0 0 24px;">
            <a href="{{ $url }}" style="display: inline-block; padding: 12px 20px; border-radius: 6px; background-color: #047857; color: #ffffff; font-weight: 600; text-decoration: none;">{{ $button }}</a>
        </p>
        @foreach ($notes as $note)
            <p style="margin: 0 0 12px; font-size: 14px;">{{ $note }}</p>
        @endforeach
        <p style="margin: 24px 0 0; font-size: 14px;">If the button doesn't work, copy this address into your browser:<br>
            <span style="word-break: break-all;">{{ $url }}</span></p>
    </div>
</body>
</html>
