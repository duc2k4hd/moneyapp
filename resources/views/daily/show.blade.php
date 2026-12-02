<x-app-layout :pageTitle="$pageTitle" heading="Quản Lý Tài Chính Hàng Ngày">
    @php
        $review = $summary['review'];
        $statusBadge = match($review->status) {
            \App\Enums\DailyReviewStatus::Confirmed => 'bg-[#F0FDF4] text-[#15803D] border-[#BBF7D0]',
            \App\Enums\DailyReviewStatus::NoActivity => 'bg-[#EFF6FF] text-[#1D4ED8] border-[#BFDBFE]',
            \App\Enums\DailyReviewStatus::NeedsReview => 'bg-[#FEF3C7] text-[#B45309] border-[#FDE68A]',
            default => 'bg-[#F8FAFC] text-[#64748B] border-[#E2E8F0]',
        };
    @endphp
    <div class="space-y-4">
        {{-- Điều hướng ngày & Trạng thái --}}
        <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <a href="{{ route('daily.show', ['date' => $prevDate]) }}">
                    <x-ui.button variant="secondary" size="sm">← Trước</x-ui.button>
                </a>
                <form method="GET" action="{{ route('daily.show') }}" class="flex items-center gap-1.5">
                    <input type="date" value="{{ $summary['date'] }}" onchange="window.location.href='{{ url('/daily') }}/' + this.value"
                        class="h-8 px-2 text-[13px] tabular-nums border border-[#E2E8F0] rounded-[6px]">
                </form>
                <a href="{{ route('daily.show', ['date' => $nextDate]) }}">
                    <x-ui.button variant="secondary" size="sm">Sau →</x-ui.button>
                </a>
            </div>

            <span class="px-2.5 py-1 text-[12px] font-medium border rounded-[4px] {{ $statusBadge }}">
                {{ $review->status->label() }}
            </span>
        </div>

        {{-- Chỉ số trong ngày --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] p-3">
                <p class="text-[12px] text-[#64748B]">Số dư đầu ngày</p>
                <p class="text-[17px] font-bold mt-1">
                    <x-finance.amount-display :amountMinor="$summary['opening_cash_minor']" :privacyMode="$privacyMode" />
                </p>
            </div>
            <div class="bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] p-3">
                <p class="text-[12px] text-[#64748B]">Thu nhập ngày</p>
                <p class="text-[17px] font-bold mt-1">
                    <x-finance.amount-display :amountMinor="$summary['income_minor']" type="income" :privacyMode="$privacyMode" />
                </p>
            </div>
            <div class="bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] p-3">
                <p class="text-[12px] text-[#64748B]">Chi tiêu ròng ngày</p>
                <p class="text-[17px] font-bold mt-1">
                    <x-finance.amount-display :amountMinor="$summary['expense_minor']" type="expense" :privacyMode="$privacyMode" />
                </p>
            </div>
            <div class="bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] p-3">
                <p class="text-[12px] text-[#64748B]">Số dư cuối ngày</p>
                <p class="text-[17px] font-bold mt-1">
                    <x-finance.amount-display :amountMinor="$summary['closing_cash_minor']" :privacyMode="$privacyMode" />
                </p>
            </div>
        </div>

        {{-- Khối xác nhận ngày --}}
        <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-[14px] font-semibold">Xác Nhận Dữ Liệu Ngày {{ \App\Services\DateBoundaryHelper::formatDate($summary['date']) }}</h2>
                <a href="{{ route('transactions.quick-add') }}">
                    <x-ui.button size="sm">+ Thêm Giao Dịch</x-ui.button>
                </a>
            </div>

            @if(in_array($review->status, [\App\Enums\DailyReviewStatus::NotReviewed, \App\Enums\DailyReviewStatus::NeedsReview], true))
                <div class="flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('daily.confirm', ['date' => $summary['date']]) }}">
                        @csrf
                        <input type="hidden" name="status" value="confirmed">
                        <x-ui.button type="submit" variant="primary" size="sm">Xác Nhận Đã Nhập Đầy Đủ</x-ui.button>
                    </form>

                    @if($summary['posted_transactions']->isEmpty())
                        <form method="POST" action="{{ route('daily.confirm', ['date' => $summary['date']]) }}">
                            @csrf
                            <input type="hidden" name="status" value="no_activity">
                            <x-ui.button type="submit" variant="secondary" size="sm">Xác Nhận Ngày Không Phát Sinh Chi Tiêu</x-ui.button>
                        </form>
                    @endif
                </div>
            @else
                <form method="POST" action="{{ route('daily.reopen', ['date' => $summary['date']]) }}">
                    @csrf
                    <x-ui.button type="submit" variant="secondary" size="sm">Mở Lại Ngày Để Bổ Sung</x-ui.button>
                </form>
            @endif
        </div>

        {{-- Danh sách giao dịch trong ngày --}}
        <div class="bg-white border border-[#E2E8F0] rounded-[6px] overflow-hidden">
            <div class="px-4 py-3 border-b border-[#E2E8F0] bg-[#F8FAFC]">
                <h2 class="text-[14px] font-semibold">Giao Dịch Trong Ngày ({{ $summary['posted_transactions']->count() }})</h2>
            </div>
            <div class="divide-y divide-[#E2E8F0]">
                @forelse($summary['posted_transactions'] as $tx)
                    <div class="px-4 py-2.5 flex items-center justify-between gap-3 text-[13px]">
                        <div>
                            <p class="font-medium text-[#0F172A]">{{ $tx->title }}</p>
                            <p class="text-[11px] text-[#64748B]">{{ $tx->category?->name ?? $tx->type->label() }}</p>
                        </div>
                        <x-finance.amount-display :amountMinor="$tx->amount_minor" :privacyMode="$privacyMode" />
                    </div>
                @empty
                    <div class="p-6 text-center text-[13px] text-[#64748B]">
                        Không có giao dịch nào được ghi sổ trong ngày này.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
