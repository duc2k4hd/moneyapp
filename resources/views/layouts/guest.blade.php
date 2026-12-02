@php
    $sysBranding = app(\App\Services\SystemSettingsService::class)->all();
    $faviconUrl = $sysBranding['favicon_path'] . '?v=' . $sysBranding['favicon_version'];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $sysBranding['primary_color'] }}">
    <link rel="icon" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
    <title>{{ $pageTitle ?? \App\Services\PageTitleHelper::forKey('login') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'], 'assets/build')
</head>
<body class="min-h-screen bg-[#F8FAFC] text-[#0F172A] flex items-center justify-center p-4">
    <div class="w-full max-w-[400px]">
        <div class="mb-6 text-center">
            @if ($sysBranding['logo_path'])
                <img src="{{ $sysBranding['logo_path'] }}?v={{ $sysBranding['favicon_version'] }}" alt="{{ $sysBranding['brand_name'] }}" class="w-11 h-11 rounded-[10px] object-contain mx-auto mb-2">
            @else
                <div class="inline-flex items-center justify-center w-10 h-10 rounded-[8px] bg-[#2563EB] text-white font-bold text-[18px] mb-2">
                    M
                </div>
            @endif
            <h1 class="text-[18px] font-semibold text-[#0F172A]">{{ $sysBranding['brand_name'] }}</h1>
            <p class="text-[12px] text-[#64748B]">{{ $sysBranding['tagline'] }}</p>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-[8px] p-5 sm:p-6">
            @if (session('status'))
                <div class="mb-4 px-3 py-2.5 text-[13px] rounded-[6px] bg-[#F0FDF4] border border-[#BBF7D0] text-[#15803D]">
                    {{ session('status') }}
                </div>
            @endif

            {{ $slot }}
        </div>
    </div>
</body>
</html>
