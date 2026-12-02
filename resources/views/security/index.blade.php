<x-layouts.crm :pageTitle="$pageTitle" :breadcrumb="[['label' => 'Bảo Mật Tài Khoản']]">
    <div class="mb-4">
        <h1 class="text-[20px] font-semibold text-[#0F172A]">Bảo Mật Tài Khoản &amp; Phiên Đăng Nhập</h1>
        <p class="text-[12.5px] text-[#64748B]">Quản lý mật khẩu, xác thực hai lớp (TOTP) và các thiết bị đang đăng nhập.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        {{-- Đổi mật khẩu --}}
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4">
            <h2 class="text-[14px] font-semibold text-[#0F172A] mb-3">Đổi Mật Khẩu</h2>
            <form method="POST" action="{{ route('security.password.update') }}" class="space-y-3">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Mật khẩu hiện tại</label>
                    <input type="password" name="current_password" required class="w-full h-8 px-2.5 text-[13px] border border-[#E2E8F0] rounded bg-white focus:border-[#2563EB] outline-none">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Mật khẩu mới</label>
                    <input type="password" name="password" required class="w-full h-8 px-2.5 text-[13px] border border-[#E2E8F0] rounded bg-white focus:border-[#2563EB] outline-none">
                </div>
                <div>
                    <label class="block text-[12.5px] font-medium mb-1">Xác nhận mật khẩu mới</label>
                    <input type="password" name="password_confirmation" required class="w-full h-8 px-2.5 text-[13px] border border-[#E2E8F0] rounded bg-white focus:border-[#2563EB] outline-none">
                </div>
                <button type="submit" class="h-8 px-3.5 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium">
                    Cập Nhật Mật Khẩu
                </button>
            </form>
        </div>

        {{-- Xác thực 2 lớp (2FA) --}}
        <div class="bg-white border border-[#E2E8F0] rounded-md p-4 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-[14px] font-semibold text-[#0F172A]">Xác Thực Hai Lớp (2FA)</h2>
                @if ($user->hasTwoFactorEnabled())
                    <span class="px-2 py-0.5 text-[11.5px] rounded bg-[#16A34A]/10 text-[#16A34A] font-medium">Đang Bật</span>
                @else
                    <span class="px-2 py-0.5 text-[11.5px] rounded bg-[#F8FAFC] border border-[#E2E8F0] text-[#64748B]">Chưa Bật</span>
                @endif
            </div>

            @if (! $user->hasTwoFactorEnabled())
                @if (! $pendingSecret)
                    <p class="text-[13px] text-[#64748B]">Bảo vệ tài khoản Admin bằng mã TOTP 6 chữ số từ ứng dụng Google Authenticator / Microsoft Authenticator.</p>
                    <form method="POST" action="{{ route('security.two-factor.prepare') }}">
                        @csrf
                        <button type="submit" class="h-8 px-3.5 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13px] font-medium">
                            Bắt Đầu Thiết Lập 2FA
                        </button>
                    </form>
                @else
                    <div class="p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded space-y-2 text-[12.5px]">
                        <div>Nhập khóa bí mật sau vào ứng dụng Authenticator:</div>
                        <div class="font-mono font-semibold text-[13px] text-[#0F172A] break-all select-all">{{ $pendingSecret }}</div>
                        <div class="text-[11.5px] text-[#64748B] break-all">URI: {{ $provisioningUri }}</div>
                    </div>
                    <form method="POST" action="{{ route('security.two-factor.enable') }}" class="flex items-end gap-2">
                        @csrf
                        <div class="flex-1">
                            <label class="block text-[12.5px] font-medium mb-1">Mã xác nhận 6 chữ số</label>
                            <input type="text" name="code" inputmode="numeric" required placeholder="000000" class="w-full h-8 px-2.5 text-[13px] tabular-nums border border-[#E2E8F0] rounded bg-white focus:border-[#2563EB] outline-none">
                        </div>
                        <button type="submit" class="h-8 px-3.5 rounded bg-[#16A34A] text-white text-[13px] font-medium">
                            Kích Hoạt
                        </button>
                    </form>
                @endif
            @else
                <div class="p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[12.5px] font-medium">Mã Khôi Phục Dự Phòng</span>
                        <form method="POST" action="{{ route('security.two-factor.recovery') }}">
                            @csrf
                            <button type="submit" class="text-[12px] text-[#2563EB] hover:underline">Tạo lại bộ mã</button>
                        </form>
                    </div>
                    <div class="grid grid-cols-2 gap-1.5 font-mono text-[12px] text-[#0F172A]">
                        @foreach ($recoveryCodes as $recoveryCode)
                            <div class="px-2 py-1 bg-white border border-[#E2E8F0] rounded">{{ $recoveryCode }}</div>
                        @endforeach
                    </div>
                </div>

                <form method="POST" action="{{ route('security.two-factor.disable') }}" class="flex items-end gap-2 pt-1">
                    @csrf
                    @method('DELETE')
                    <div class="flex-1">
                        <label class="block text-[12.5px] font-medium mb-1">Nhập mật khẩu để tắt 2FA</label>
                        <input type="password" name="current_password" required class="w-full h-8 px-2.5 text-[13px] border border-[#E2E8F0] rounded bg-white focus:border-[#2563EB] outline-none">
                    </div>
                    <button type="submit" class="h-8 px-3.5 rounded border border-[#DC2626] text-[#DC2626] hover:bg-[#DC2626]/10 text-[13px] font-medium">
                        Tắt 2FA
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Quản lý phiên đăng nhập --}}
    <div class="mt-4 bg-white border border-[#E2E8F0] rounded-md p-4">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
            <div>
                <h2 class="text-[14px] font-semibold text-[#0F172A]">Các Phiên Đăng Nhập Đang Hoạt Động</h2>
                <p class="text-[12px] text-[#64748B]">Theo dõi và thu hồi các phiên trên thiết bị khác.</p>
            </div>
            <form method="POST" action="{{ route('security.sessions.revoke-others') }}" class="flex items-center gap-2">
                @csrf
                <input type="password" name="current_password" required placeholder="Mật khẩu hiện tại" class="h-8 px-2.5 text-[13px] border border-[#E2E8F0] rounded bg-white focus:border-[#2563EB] outline-none">
                <button type="submit" class="h-8 px-3 rounded border border-[#E2E8F0] bg-[#F8FAFC] hover:bg-white text-[13px] font-medium">
                    Đăng Xuất Thiết Bị Khác
                </button>
            </form>
        </div>

        <div class="divide-y divide-[#E2E8F0] text-[13px]">
            @forelse ($sessions as $session)
                <div class="py-2 flex flex-wrap items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-medium text-[#0F172A] flex items-center gap-2">
                            <span>IP: {{ $session['ip_address'] }}</span>
                            @if ($session['is_current'])
                                <span class="px-1.5 py-0.5 text-[11px] rounded bg-[#16A34A]/10 text-[#16A34A]">Phiên hiện tại</span>
                            @endif
                        </div>
                        <div class="text-[11.5px] text-[#64748B] truncate max-w-2xl">{{ $session['user_agent'] }}</div>
                    </div>
                    <div class="text-[12px] text-[#64748B] tabular-nums">Hoạt động: {{ $session['last_active'] }}</div>
                </div>
            @empty
                <div class="py-4 text-center text-[#64748B]">Không có phiên nào được ghi nhận trong database.</div>
            @endforelse
        </div>
    </div>
</x-layouts.crm>
