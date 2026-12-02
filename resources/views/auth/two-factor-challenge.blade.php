<x-layouts.guest :pageTitle="$pageTitle">
    <h1 class="text-[18px] font-semibold text-[#0F172A] mb-1">Xác Thực Hai Lớp (2FA)</h1>
    <p class="text-[12.5px] text-[#64748B] mb-4">Nhập mã 6 chữ số từ ứng dụng xác thực hoặc dùng mã khôi phục.</p>

    <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-3.5" x-data="{ useRecovery: false }">
        @csrf

        <div x-show="!useRecovery">
            <label for="code" class="block text-[13px] font-medium text-[#0F172A] mb-1">Mã xác thực 6 chữ số</label>
            <input
                id="code"
                name="code"
                type="text"
                inputmode="numeric"
                autocomplete="one-time-code"
                placeholder="000000"
                class="w-full h-9 px-3 text-[14px] tracking-widest tabular-nums border border-[#E2E8F0] rounded bg-white focus:border-[#2563EB] outline-none"
            >
        </div>

        <div x-show="useRecovery" x-cloak>
            <label for="recovery_code" class="block text-[13px] font-medium text-[#0F172A] mb-1">Mã khôi phục</label>
            <input
                id="recovery_code"
                name="recovery_code"
                type="text"
                placeholder="XXXXX-XXXXX"
                class="w-full h-9 px-3 text-[13.5px] uppercase tabular-nums border border-[#E2E8F0] rounded bg-white focus:border-[#2563EB] outline-none"
            >
        </div>

        <button
            type="submit"
            class="w-full h-9 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13.5px] font-medium"
        >
            Xác Nhận
        </button>

        <div class="flex items-center justify-between pt-1 text-[12.5px]">
            <button type="button" @click="useRecovery = !useRecovery" class="text-[#2563EB] hover:underline">
                <span x-text="useRecovery ? 'Dùng mã 6 chữ số' : 'Dùng mã khôi phục'"></span>
            </button>
            <button type="submit" form="logout-2fa-form" class="text-[#64748B] hover:text-[#0F172A]">
                Đăng xuất
            </button>
        </div>
    </form>

    <form id="logout-2fa-form" method="POST" action="{{ route('logout') }}" class="hidden">
        @csrf
    </form>
</x-layouts.guest>
