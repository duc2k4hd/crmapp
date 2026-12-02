<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/png" href="{{ asset('assets/branding/favicon.png') }}">
    <title>403 — Không Có Quyền Truy Cập | CRM App</title>
    @vite(['resources/css/app.css'], 'assets/build')
</head>
<body class="bg-[#F8FAFC] text-[#0F172A] min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white border border-[#E2E8F0] rounded-lg p-6 text-center space-y-4 shadow-xs">
        <div class="w-12 h-12 rounded-full bg-[#DC2626]/10 text-[#DC2626] mx-auto flex items-center justify-center font-bold text-lg">
            403
        </div>
        <h1 class="text-[18px] font-semibold text-[#0F172A]">Truy Cập Bị Từ Chối</h1>
        <p class="text-[13.5px] text-[#64748B] leading-relaxed">
            {{ $exception->getMessage() ?: 'Tài khoản của bạn không có quyền truy cập vào phân hệ hoặc dữ liệu này. Sự kiện đã được ghi nhận vào nhật ký bảo mật.' }}
        </p>
        <div class="pt-2 flex items-center justify-center gap-2">
            <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded bg-[#2563EB] text-white text-[13px] font-medium hover:bg-[#1D4ED8]">
                Quay Lại Tổng Quan
            </a>
            <button type="button" onclick="history.back()" class="px-4 py-2 rounded border border-[#E2E8F0] bg-white text-[#0F172A] text-[13px] font-medium hover:bg-[#F8FAFC]">
                Trang Trước
            </button>
        </div>
    </div>
</body>
</html>
