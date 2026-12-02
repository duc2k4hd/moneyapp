<x-app-layout :pageTitle="$pageTitle" heading="Lịch Tài Chính">
    <div class="space-y-4">
        <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-3.5 flex items-center justify-between">
            <a href="{{ route('calendar.index', ['year' => $prevYear, 'month' => $prevMonth]) }}">
                <x-ui.button variant="secondary" size="sm">← Tháng Trước</x-ui.button>
            </a>
            <h2 class="text-[15px] font-semibold text-[#0F172A]">
                Tháng {{ $startOfMonth->format('m/Y') }}
            </h2>
            <a href="{{ route('calendar.index', ['year' => $nextYear, 'month' => $nextMonth]) }}">
                <x-ui.button variant="secondary" size="sm">Tháng Sau →</x-ui.button>
            </a>
        </div>

        {{-- Lưới tháng trên Desktop & Agenda trên Mobile --}}
        <div class="hidden md:grid grid-cols-7 gap-1.5">
            @foreach(['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'] as $dow)
                <div class="text-center text-[12px] font-semibold text-[#64748B] py-1">{{ $dow }}</div>
            @endforeach

            @php $offset = $startOfMonth->dayOfWeekIso - 1; @endphp
            @for($i = 0; $i < $offset; $i++)
                <div class="min-h-[86px] bg-[#F8FAFC]/50 rounded-[6px]"></div>
            @endfor

            @foreach($days as $day)
                <a href="{{ route('daily.show', ['date' => $day['date_str']]) }}"
                   class="min-h-[86px] p-2 bg-white border border-[#E2E8F0] rounded-[6px] hover:border-[#2563EB] flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-[12px] font-semibold tabular-nums">{{ $day['date']->day }}</span>
                        @if($day['review'] && in_array($day['review']->status, [\App\Enums\DailyReviewStatus::Confirmed, \App\Enums\DailyReviewStatus::NoActivity], true))
                            <span class="w-2 h-2 rounded-full bg-[#16A34A]" title="Đã xác nhận"></span>
                        @endif
                    </div>
                    <div class="space-y-0.5 text-[11px] text-right">
                        @if($day['income_minor'] > 0)
                            <div class="text-[#16A34A] tabular-nums">+{{ \App\Services\MoneyFormatter::formatCompact($day['income_minor'], $privacyMode) }}</div>
                        @endif
                        @if($day['expense_minor'] > 0)
                            <div class="text-[#DC2626] tabular-nums">−{{ \App\Services\MoneyFormatter::formatCompact($day['expense_minor'], $privacyMode) }}</div>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>

        {{-- Agenda View trên Mobile --}}
        <div class="md:hidden divide-y divide-[#E2E8F0] bg-white border border-[#E2E8F0] rounded-[6px]">
            @foreach($days as $day)
                @if($day['tx_count'] > 0 || $day['review'])
                    <a href="{{ route('daily.show', ['date' => $day['date_str']]) }}" class="px-3.5 py-2.5 flex items-center justify-between text-[13px]">
                        <div>
                            <p class="font-medium text-[#0F172A] tabular-nums">{{ $day['date']->format('d/m/Y') }}</p>
                            <p class="text-[11px] text-[#64748B]">{{ $day['tx_count'] }} giao dịch</p>
                        </div>
                        <div class="text-right tabular-nums text-[12px]">
                            @if($day['income_minor'] > 0)
                                <div class="text-[#16A34A]">+{{ \App\Services\MoneyFormatter::format($day['income_minor'], null, false, $privacyMode) }}</div>
                            @endif
                            @if($day['expense_minor'] > 0)
                                <div class="text-[#DC2626]">−{{ \App\Services\MoneyFormatter::format($day['expense_minor'], null, false, $privacyMode) }}</div>
                            @endif
                        </div>
                    </a>
                @endif
            @endforeach
        </div>
    </div>
</x-app-layout>
