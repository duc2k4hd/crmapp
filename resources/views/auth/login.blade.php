<x-layouts.guest :pageTitle="$pageTitle">
    <h1 class="text-[18px] font-semibold text-[#0F172A] mb-1">Đăng Nhập Hệ Thống</h1>
    <p class="text-[12.5px] text-[#64748B] mb-4">Khu vực quản trị nội bộ, chỉ dành cho tài khoản được cấp quyền.</p>

    <form method="POST" action="{{ route('login.store') }}" class="space-y-3.5">
        @csrf

        <div>
            <label for="email" class="block text-[13px] font-medium text-[#0F172A] mb-1">Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="email"
                class="w-full h-9 px-3 text-[13.5px] border border-[#E2E8F0] rounded bg-white focus:border-[#2563EB] outline-none"
            >
        </div>

        <div>
            <div class="flex items-center justify-between mb-1">
                <label for="password" class="block text-[13px] font-medium text-[#0F172A]">Mật khẩu</label>
                <a href="{{ route('password.request') }}" class="text-[12px] text-[#2563EB] hover:underline">Quên mật khẩu?</a>
            </div>
            <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="current-password"
                class="w-full h-9 px-3 text-[13.5px] border border-[#E2E8F0] rounded bg-white focus:border-[#2563EB] outline-none"
            >
        </div>

        <label class="flex items-center gap-2 text-[13px] text-[#0F172A] cursor-pointer">
            <input type="checkbox" name="remember" value="1" class="rounded border-[#E2E8F0]">
            <span>Ghi nhớ đăng nhập</span>
        </label>

        <button
            type="submit"
            class="w-full h-9 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13.5px] font-medium transition-colors"
        >
            Đăng Nhập
        </button>
    </form>
</x-layouts.guest>
