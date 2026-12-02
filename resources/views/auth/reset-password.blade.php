<x-layouts.guest :pageTitle="$pageTitle">
    <h1 class="text-[18px] font-semibold text-[#0F172A] mb-4">Đặt Lại Mật Khẩu</h1>

    <form method="POST" action="{{ route('password.update') }}" class="space-y-3.5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="block text-[13px] font-medium text-[#0F172A] mb-1">Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $email) }}"
                required
                class="w-full h-9 px-3 text-[13.5px] border border-[#E2E8F0] rounded bg-white focus:border-[#2563EB] outline-none"
            >
        </div>

        <div>
            <label for="password" class="block text-[13px] font-medium text-[#0F172A] mb-1">Mật khẩu mới</label>
            <input
                id="password"
                name="password"
                type="password"
                required
                class="w-full h-9 px-3 text-[13.5px] border border-[#E2E8F0] rounded bg-white focus:border-[#2563EB] outline-none"
            >
        </div>

        <div>
            <label for="password_confirmation" class="block text-[13px] font-medium text-[#0F172A] mb-1">Xác nhận mật khẩu</label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                required
                class="w-full h-9 px-3 text-[13.5px] border border-[#E2E8F0] rounded bg-white focus:border-[#2563EB] outline-none"
            >
        </div>

        <button
            type="submit"
            class="w-full h-9 rounded bg-[#2563EB] hover:bg-[#3B82F6] text-white text-[13.5px] font-medium"
        >
            Cập Nhật Mật Khẩu
        </button>
    </form>
</x-layouts.guest>
