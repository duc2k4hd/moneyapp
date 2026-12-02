<x-guest-layout :pageTitle="$pageTitle">
    <h2 class="text-[16px] font-semibold text-[#0F172A] mb-1">Ứng Dụng Đã Khóa</h2>
    <p class="text-[13px] text-[#64748B] mb-4">Nhập mã App PIN 6 chữ số để tiếp tục sử dụng.</p>
    <form method="POST" action="{{ route('app.unlock') }}" class="space-y-4">
        @csrf
        <div>
            <label for="pin" class="block text-[13px] font-medium text-[#0F172A] mb-1">Mã PIN (6 chữ số)</label>
            <input id="pin" name="pin" type="password" inputmode="numeric" maxlength="6" required autofocus
                class="w-full h-11 px-3 text-center text-[18px] tracking-[0.4em] tabular-nums bg-white border border-[#E2E8F0] rounded-[6px] focus:outline-none focus:border-[#2563EB]">
            @error('pin')<p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>@enderror
        </div>
        <x-ui.button type="submit" size="lg" class="w-full">Mở Khóa</x-ui.button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">
        @csrf
        <button type="submit" class="text-[12px] text-[#64748B] hover:text-[#DC2626] cursor-pointer">Đăng xuất tài khoản</button>
    </form>
</x-guest-layout>
