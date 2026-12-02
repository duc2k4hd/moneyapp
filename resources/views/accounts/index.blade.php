<x-app-layout :pageTitle="$pageTitle" heading="Quản Lý Ví Tiền & Tài Khoản">
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] p-3.5">
            <div>
                <p class="text-[12px] text-[#64748B]">Tổng Tiền Khả Dụng (Theo Dữ Liệu Ghi Nhận)</p>
                <p class="text-[22px] font-bold mt-0.5">
                    <x-finance.amount-display :amountMinor="$totalAvailableCash" :privacyMode="$privacyMode" />
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('accounts.index', $showArchived ? [] : ['archived' => 1]) }}">
                    <x-ui.button variant="secondary" size="sm">
                        {{ $showArchived ? 'Ẩn Tài Khoản Đã Đóng' : 'Xem Tài Khoản Lưu Trữ' }}
                    </x-ui.button>
                </a>
                <a href="{{ route('accounts.create') }}">
                    <x-ui.button size="sm">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>Thêm Tài Khoản</span>
                    </x-ui.button>
                </a>
            </div>
        </div>

        @if($accounts->isEmpty())
            <x-ui.empty-state
                icon="wallet"
                title="Chưa Có Ví Tiền Hoặc Tài Khoản Nào"
                description="Hãy thêm ví tiền mặt, tài khoản ngân hàng hoặc ví điện tử đầu tiên để bắt đầu theo dõi tài chính."
            >
                <x-slot:action>
                    <a href="{{ route('accounts.create') }}">
                        <x-ui.button>Tạo Tài Khoản Đầu Tiên</x-ui.button>
                    </a>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                @foreach($accounts as $account)
                    @php
                        $balance = $account->currentBalanceMinor();
                        $isLiability = $account->ledgerAccount?->type === \App\Enums\LedgerAccountType::Liability;
                    @endphp
                    <a href="{{ route('accounts.show', $account) }}"
                       class="block bg-white border border-[#E2E8F0] rounded-[6px] p-3.5 hover:border-[#2563EB] transition-colors">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $account->color }}"></span>
                                    <h3 class="text-[14px] font-semibold text-[#0F172A] truncate">{{ $account->name }}</h3>
                                </div>
                                <p class="text-[12px] text-[#64748B] mt-0.5">
                                    {{ $account->account_type->label() }}
                                    @if($account->institution_name) · {{ $account->institution_name }} @endif
                                    @if($account->last_four) (••{{ $account->last_four }}) @endif
                                </p>
                            </div>

                            @if($account->status !== \App\Enums\FinancialAccountStatus::Active)
                                <span class="px-2 py-0.5 text-[11px] rounded-[4px] bg-[#F1F5F9] text-[#64748B]">
                                    {{ $account->status->label() }}
                                </span>
                            @endif
                        </div>

                        <div class="mt-3 pt-2.5 border-t border-[#E2E8F0] flex items-baseline justify-between">
                            <span class="text-[11px] text-[#64748B]">{{ $isLiability ? 'Dư nợ hiện tại' : 'Số dư ghi nhận' }}</span>
                            <span class="text-[16px] font-bold">
                                <x-finance.amount-display
                                    :amountMinor="$balance"
                                    :currencyCode="$account->currency_code"
                                    :type="$isLiability && $balance > 0 ? 'expense' : 'neutral'"
                                    :privacyMode="$privacyMode"
                                />
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>
