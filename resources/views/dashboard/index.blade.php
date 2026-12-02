<x-app-layout :pageTitle="$pageTitle" heading="Tổng Quan Tài Chính">
    <div class="space-y-4">
        {{-- KPI Summary Strip (Dữ liệu thực từ Ledger sau khi triển khai Phase 2) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
            <div class="bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] p-3.5">
                <div class="flex items-center justify-between text-[12px] text-[#64748B]">
                    <span>Tiền Khả Dụng</span>
                    <i data-lucide="wallet" class="w-4 h-4"></i>
                </div>
                <div class="mt-1.5 text-[22px] font-bold">
                    <x-finance.amount-display :amountMinor="0" :privacyMode="$settings->privacy_mode" />
                </div>
                <p class="mt-1 text-[11px] text-[#64748B]">Cập nhật ngày {{ $todayFormatted }}</p>
            </div>

            <div class="bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] p-3.5">
                <div class="flex items-center justify-between text-[12px] text-[#64748B]">
                    <span>Thu Nhập Tháng Này</span>
                    <i data-lucide="arrow-down-left" class="w-4 h-4 text-[#16A34A]"></i>
                </div>
                <div class="mt-1.5 text-[22px] font-bold">
                    <x-finance.amount-display :amountMinor="0" type="income" :privacyMode="$settings->privacy_mode" />
                </div>
                <p class="mt-1 text-[11px] text-[#64748B]">Từ Sổ cái kép</p>
            </div>

            <div class="bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] p-3.5">
                <div class="flex items-center justify-between text-[12px] text-[#64748B]">
                    <span>Chi Tiêu Tháng Này</span>
                    <i data-lucide="arrow-up-right" class="w-4 h-4 text-[#DC2626]"></i>
                </div>
                <div class="mt-1.5 text-[22px] font-bold">
                    <x-finance.amount-display :amountMinor="0" type="expense" :privacyMode="$settings->privacy_mode" />
                </div>
                <p class="mt-1 text-[11px] text-[#64748B]">Chi tiêu ròng sau hoàn tiền</p>
            </div>

            <div class="bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] p-3.5">
                <div class="flex items-center justify-between text-[12px] text-[#64748B]">
                    <span>Giá Trị Tài Sản Ròng</span>
                    <i data-lucide="trending-up" class="w-4 h-4 text-[#2563EB]"></i>
                </div>
                <div class="mt-1.5 text-[22px] font-bold">
                    <x-finance.amount-display :amountMinor="0" :privacyMode="$settings->privacy_mode" />
                </div>
                <p class="mt-1 text-[11px] text-[#64748B]">Tài sản trừ nợ phải trả</p>
            </div>
        </div>

        {{-- Empty state thực tế khi chưa có module Ví / Giao dịch (Phase 2 & 3) --}}
        <x-ui.empty-state
            icon="shield-check"
            title="Nền Tảng Money App Đã Sẵn Sàng"
            description="Hệ thống xác thực, bảo mật, cài đặt và khung giao diện đã hoạt động. Bước tiếp theo (Phase 2) sẽ kích hoạt Sổ Cái Kép và Ví Tiền."
        >
            <x-slot:action>
                <a href="{{ route('settings.index') }}">
                    <x-ui.button variant="secondary">Cấu Hình Hệ Thống</x-ui.button>
                </a>
            </x-slot:action>
        </x-ui.empty-state>
    </div>
</x-app-layout>
