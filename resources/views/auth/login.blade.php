<x-guest-layout :pageTitle="$pageTitle">
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-[13px] font-medium text-[#0F172A] mb-1">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                class="w-full h-10 px-3 text-[14px] bg-white border border-[#E2E8F0] rounded-[6px] focus:outline-none focus:border-[#2563EB]">
            @error('email')
                <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="flex items-center justify-between mb-1">
                <label for="password" class="block text-[13px] font-medium text-[#0F172A]">Mật khẩu</label>
                <a href="{{ route('password.request') }}" class="text-[12px] text-[#2563EB] hover:underline">Quên mật khẩu?</a>
            </div>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                class="w-full h-10 px-3 text-[14px] bg-white border border-[#E2E8F0] rounded-[6px] focus:outline-none focus:border-[#2563EB]">
            @error('password')
                <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>

        <label class="inline-flex items-center gap-2 text-[13px] text-[#64748B] cursor-pointer">
            <input type="checkbox" name="remember" class="rounded border-[#E2E8F0] text-[#2563EB]">
            <span>Ghi nhớ đăng nhập</span>
        </label>

        <x-ui.button type="submit" size="lg" class="w-full">Đăng Nhập</x-ui.button>
    </form>
</x-guest-layout>
