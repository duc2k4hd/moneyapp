<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>{{ $subjectText }}</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #F8FAFC; color: #0F172A; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 24px;">
        <h2 style="margin: 0 0 12px; font-size: 18px; color: #0F172A;">{{ $subjectText }}</h2>
        <p style="margin: 0 0 18px; font-size: 14px; line-height: 1.6; color: #334155;">
            {{ $bodyText }}
        </p>
        @if ($privacyMode)
            <p style="margin: 0 0 18px; font-size: 12px; color: #64748B;">
                Chế độ bảo mật email đang bật: số dư và số tiền chi tiết được ẩn khỏi nội dung thư.
            </p>
        @endif
        @if ($actionUrl)
            <a href="{{ $actionUrl }}" style="display: inline-block; padding: 10px 18px; background: #2563EB; color: #FFFFFF; text-decoration: none; border-radius: 8px; font-size: 14px; font-weight: 600;">
                Mở {{ config('moneyapp.brand_name', 'Money App') }}
            </a>
        @endif
    </div>
</body>
</html>
