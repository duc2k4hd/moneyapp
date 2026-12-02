<x-guest-layout :pageTitle="$pageTitle">
    <h2 class="text-[16px] font-semibold text-[#0F172A] mb-1">Quên Mật Khẩu</h2>
    <p class="text-[13px] text-[#64748B] mb-4">Nhập email tài khoản để nhận liên kết đặt lại mật khẩu.</p>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-[13px] font-medium text-[#0F172A] mb-1">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                class="w-full h-10 px-3 text-[14px] bg-white border border-[#E2E8F0] rounded-[6px] focus:outline-none focus:border-[#2563EB]">
            @error('email')
                <p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>
            @enderror
        </div>
        <x-ui.button type="submit" size="lg" class="w-full">Gửi Liên Kết Đặt Lại</x-ui.button>
        <div class="text-center">
            <a href="{{ route('login') }}" class="text-[12px] text-[#64748B] hover:text-[#0F172A]">Quay lại đăng nhập</a>
        </div>
    </form>
</x-guest-layout>
