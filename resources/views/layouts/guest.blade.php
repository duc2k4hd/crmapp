@php
    $branding = app(\App\Domains\System\Services\AppSettingsService::class)->getGroup('branding');
    $appName = ($branding['app_name'] ?? '') !== '' ? $branding['app_name'] : config('crm.name');
    $siteTitle = ($branding['site_title'] ?? '') !== '' ? $branding['site_title'] : config('crm.website_title');
    $loginSubtitle = ($branding['login_subtitle'] ?? '') !== '' ? $branding['login_subtitle'] : 'Hệ thống Quản lý Khách hàng & Bán hàng';
    $faviconPath = ($branding['favicon_path'] ?? '') !== '' ? $branding['favicon_path'] : 'assets/branding/favicon.png';
    $logoPath = (string) ($branding['logo_path'] ?? '');
    $primaryColor = ($branding['primary_color'] ?? '') !== '' ? $branding['primary_color'] : '#2563EB';
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/png" href="{{ asset($faviconPath) }}">
    <link rel="apple-touch-icon" href="{{ asset($faviconPath) }}">
    <meta name="theme-color" content="{{ $primaryColor }}">
    <title>{{ $pageTitle ?? $siteTitle }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'], 'assets/build')
</head>
<body class="min-h-screen bg-[#F8FAFC] text-[#0F172A] flex items-center justify-center p-4">
    <div class="w-full max-w-[400px] bg-white border border-[#E2E8F0] rounded-md p-6">
        <div class="flex items-center gap-2.5 mb-5">
            @if ($logoPath !== '' && file_exists(public_path($logoPath)))
                <img src="{{ asset($logoPath) }}" alt="{{ $appName }}" class="w-8 h-8 rounded object-contain shrink-0">
            @else
                <div class="w-8 h-8 rounded text-white flex items-center justify-center font-semibold text-sm shrink-0" style="background-color: {{ $primaryColor }}">
                    {{ mb_strtoupper(mb_substr($appName, 0, 2)) }}
                </div>
            @endif
            <div>
                <div class="font-semibold text-[15px] text-[#0F172A] leading-tight">{{ $appName }}</div>
                <div class="text-[11.5px] text-[#64748B]">{{ $loginSubtitle }}</div>
            </div>
        </div>

        @if (session('status'))
            <div class="mb-4 px-3 py-2 text-[13px] rounded border border-[#16A34A]/30 bg-[#16A34A]/10 text-[#16A34A]">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 px-3 py-2 text-[13px] rounded border border-[#DC2626]/30 bg-[#DC2626]/10 text-[#DC2626]">
                {{ $errors->first() }}
            </div>
        @endif

        {{ $slot }}
    </div>
</body>
</html>
