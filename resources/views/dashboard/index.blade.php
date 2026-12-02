<x-app-layout :pageTitle="$pageTitle" heading="Tổng Quan Tài Chính">
    <div class="space-y-4">
        {{-- KPI Summary Strip từ dữ liệu thật trên Ledger --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
            <div class="bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] p-3.5">
                <div class="flex items-center justify-between text-[12px] text-[#64748B]">
                    <span>Tiền Khả Dụng</span>
                    <i data-lucide="wallet" class="w-4 h-4"></i>
                </div>
                <div class="mt-1.5 text-[22px] font-bold">
                    <x-finance.amount-display :amountMinor="$availableCash" :privacyMode="$settings->privacy_mode" />
                </div>
                <p class="mt-1 text-[11px] text-[#64748B]">Cập nhật ngày {{ $todayFormatted }}</p>
            </div>

            <div class="bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] p-3.5">
                <div class="flex items-center justify-between text-[12px] text-[#64748B]">
                    <span>Thu Nhập Tháng Này</span>
                    <i data-lucide="arrow-down-left" class="w-4 h-4 text-[#16A34A]"></i>
                </div>
                <div class="mt-1.5 text-[22px] font-bold">
                    <x-finance.amount-display :amountMinor="$monthIncome" type="income" :privacyMode="$settings->privacy_mode" />
                </div>
                <p class="mt-1 text-[11px] text-[#64748B]">Thu nhập ròng từ Sổ cái kép</p>
            </div>

            <div class="bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] p-3.5">
                <div class="flex items-center justify-between text-[12px] text-[#64748B]">
                    <span>Chi Tiêu Tháng Này</span>
                    <i data-lucide="arrow-up-right" class="w-4 h-4 text-[#DC2626]"></i>
                </div>
                <div class="mt-1.5 text-[22px] font-bold">
                    <x-finance.amount-display :amountMinor="$monthExpense" type="expense" :privacyMode="$settings->privacy_mode" />
                </div>
                <p class="mt-1 text-[11px] text-[#64748B]">Chi tiêu ròng sau hoàn tiền</p>
            </div>

            <div class="bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] p-3.5">
                <div class="flex items-center justify-between text-[12px] text-[#64748B]">
                    <span>Giá Trị Tài Sản Ròng</span>
                    <i data-lucide="trending-up" class="w-4 h-4 text-[#2563EB]"></i>
                </div>
                <div class="mt-1.5 text-[22px] font-bold">
                    <x-finance.amount-display :amountMinor="$netWorth" :privacyMode="$settings->privacy_mode" />
                </div>
                <p class="mt-1 text-[11px] text-[#64748B]">Tài sản trừ nợ phải trả</p>
            </div>
        </div>

        {{-- Thanh hành động nhanh --}}
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('transactions.quick-add') }}">
                <x-ui.button size="sm">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Nhập Giao Dịch Nhanh</span>
                </x-ui.button>
            </a>
            <a href="{{ route('accounts.index') }}">
                <x-ui.button variant="secondary" size="sm">Ví Tiền ({{ $accounts->count() }})</x-ui.button>
            </a>
            <a href="{{ route('transactions.index') }}">
                <x-ui.button variant="secondary" size="sm">Sổ Giao Dịch</x-ui.button>
            </a>
        </div>

        {{-- Giao dịch gần đây --}}
        <div class="bg-white border border-[#E2E8F0] rounded-[6px] overflow-hidden">
            <div class="px-4 py-3 border-b border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-between">
                <h2 class="text-[14px] font-semibold">Giao Dịch Gần Đây</h2>
                <a href="{{ route('transactions.index') }}" class="text-[12px] text-[#2563EB] hover:underline">Xem tất cả</a>
            </div>
            <div class="divide-y divide-[#E2E8F0]">
                @forelse($recentTransactions as $tx)
                    @php
                        $displayType = match($tx->type) {
                            \App\Enums\TransactionType::Income, \App\Enums\TransactionType::Refund => 'income',
                            \App\Enums\TransactionType::Expense, \App\Enums\TransactionType::CreditPurchase => 'expense',
                            default => 'transfer',
                        };
                    @endphp
                    <div class="px-4 py-2.5 flex items-center justify-between gap-3 text-[13px]">
                        <div class="min-w-0">
                            <p class="font-medium text-[#0F172A] truncate">{{ $tx->title }}</p>
                            <p class="text-[11px] text-[#64748B]">
                                {{ \App\Services\DateBoundaryHelper::formatDate($tx->effective_date) }}
                                · {{ $tx->category?->name ?? $tx->type->label() }}
                            </p>
                        </div>
                        <x-finance.amount-display :amountMinor="$tx->amount_minor" :type="$displayType" :showSign="true" :privacyMode="$settings->privacy_mode" />
                    </div>
                @empty
                    <div class="p-6 text-center text-[13px] text-[#64748B]">
                        Chưa có giao dịch nào. Hãy tạo ví tiền và nhập giao dịch đầu tiên.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
