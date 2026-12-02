<x-guest-layout :pageTitle="$pageTitle">
    <div x-data="{ useRecovery: false }">
        <h2 class="text-[16px] font-semibold text-[#0F172A] mb-1">Xác Thực Hai Lớp (2FA)</h2>
        <p class="text-[13px] text-[#64748B] mb-4" x-show="!useRecovery">Nhập mã 6 chữ số từ ứng dụng xác thực của bạn.</p>
        <p class="text-[13px] text-[#64748B] mb-4" x-show="useRecovery" x-cloak>Nhập một trong các mã khôi phục dự phòng dùng một lần.</p>

        <form method="POST" action="{{ route('two-factor.login') }}" class="space-y-4">
            @csrf
            <div x-show="!useRecovery">
                <label for="code" class="block text-[13px] font-medium text-[#0F172A] mb-1">Mã xác thực 6 số</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                    class="w-full h-10 px-3 text-[14px] tabular-nums bg-white border border-[#E2E8F0] rounded-[6px] focus:outline-none focus:border-[#2563EB]">
            </div>

            <div x-show="useRecovery" x-cloak>
                <label for="recovery_code" class="block text-[13px] font-medium text-[#0F172A] mb-1">Mã khôi phục</label>
                <input id="recovery_code" name="recovery_code" type="text" autocomplete="off"
                    class="w-full h-10 px-3 text-[14px] bg-white border border-[#E2E8F0] rounded-[6px] focus:outline-none focus:border-[#2563EB]">
            </div>

            @error('code')
                <p class="text-[12px] text-[#DC2626]">{{ $message }}</p>
            @enderror

            <x-ui.button type="submit" size="lg" class="w-full">Xác Nhận</x-ui.button>

            <div class="text-center">
                <button type="button" x-on:click="useRecovery = !useRecovery" class="text-[12px] text-[#2563EB] hover:underline cursor-pointer">
                    <span x-show="!useRecovery">Sử dụng mã khôi phục dự phòng</span>
                    <span x-show="useRecovery" x-cloak>Quay lại nhập mã 6 số</span>
                </button>
            </div>
        </form>
    </div>
</x-guest-layout>
