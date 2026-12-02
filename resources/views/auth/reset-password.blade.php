<x-guest-layout :pageTitle="$pageTitle">
    <h2 class="text-[16px] font-semibold text-[#0F172A] mb-4">Đặt Lại Mật Khẩu</h2>
    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div>
            <label for="email" class="block text-[13px] font-medium text-[#0F172A] mb-1">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $request->email) }}" required
                class="w-full h-10 px-3 text-[14px] bg-white border border-[#E2E8F0] rounded-[6px] focus:outline-none focus:border-[#2563EB]">
            @error('email')<p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="block text-[13px] font-medium text-[#0F172A] mb-1">Mật khẩu mới (tối thiểu 12 ký tự)</label>
            <input id="password" name="password" type="password" required
                class="w-full h-10 px-3 text-[14px] bg-white border border-[#E2E8F0] rounded-[6px] focus:outline-none focus:border-[#2563EB]">
            @error('password')<p class="mt-1 text-[12px] text-[#DC2626]">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="block text-[13px] font-medium text-[#0F172A] mb-1">Xác nhận mật khẩu</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required
                class="w-full h-10 px-3 text-[14px] bg-white border border-[#E2E8F0] rounded-[6px] focus:outline-none focus:border-[#2563EB]">
        </div>
        <x-ui.button type="submit" size="lg" class="w-full">Lưu Mật Khẩu Mới</x-ui.button>
    </form>
</x-guest-layout>
