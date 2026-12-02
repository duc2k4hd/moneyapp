<x-guest-layout :pageTitle="$pageTitle">
    <h2 class="text-[16px] font-semibold text-[#0F172A] mb-1">Xác Nhận Mật Khẩu</h2>
    <p class="text-[13px] text-[#64748B] mb-4">Đây là khu vực nhạy cảm. Vui lòng nhập lại mật khẩu để tiếp tục.</p>
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf
        <div>
            <label for="password" class="block text-[13px] font-medium text-[#0F172A] mb-1">Mật khẩu hiện tại</label>
            <input id="password" name="password" type="password" required autofocus
                class="w-full h-10 px-3 text-[14px] bg-white border border-[#E2E8F0] rounded-[6px] focus:outline-none focus:border-[#2563EB]">
            @error('password')<p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>@enderror
        </div>
        <x-ui.button type="submit" size="lg" class="w-full">Xác Nhận</x-ui.button>
    </form>
</x-guest-layout>
