<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $pageTitle ?? config('crm.website_title') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'], 'assets/build')
</head>
<body class="min-h-screen bg-[#F8FAFC] text-[#0F172A] flex items-center justify-center p-4">
    <div class="w-full max-w-[400px] bg-white border border-[#E2E8F0] rounded-md p-6">
        <div class="flex items-center gap-2.5 mb-5">
            <div class="w-8 h-8 rounded bg-[#2563EB] text-white flex items-center justify-center font-semibold text-sm">
                CR
            </div>
            <div>
                <div class="font-semibold text-[15px] text-[#0F172A] leading-tight">{{ config('crm.name') }}</div>
                <div class="text-[11.5px] text-[#64748B]">Hệ thống Quản lý Khách hàng &amp; Bán hàng</div>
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
