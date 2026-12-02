<x-layouts.guest :pageTitle="$pageTitle">
    <h1 class="text-[18px] font-semibold text-[#0F172A] mb-1">Quên Mật Khẩu</h1>
    <p class="text-[12.5px] text-[#64748B] mb-4">Nhập email tài khoản quản trị để nhận liên kết đặt lại mật khẩu.</p>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-3.5">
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
                class="w-full h-9 px-3 text-[13.5px] border border-[#E2E8F0] rounded bg-white focus:border-[#2563EB] outline-none"
            >
        </div>

        <button
            type="submit"
            class="w-full h-9 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13.5px] font-medium"
        >
            Gửi Liên Kết Đặt Lại
        </button>

        <div class="text-center pt-1">
            <a href="{{ route('login') }}" class="text-[12.5px] text-[#2563EB] hover:underline">Quay lại đăng nhập</a>
        </div>
    </form>
</x-layouts.guest>
