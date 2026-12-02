<x-app-layout :title="$pageTitle">
    <div class="space-y-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-[#0F172A]">Dự Báo Dòng Tiền Tương Lai</h1>
                <p class="text-sm text-[#64748B]">Phát hiện sớm ngày có nguy cơ thiếu hụt tiền mặt trước khi đến hạn thanh toán.</p>
            </div>
            <form method="GET" action="{{ route('forecast.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="days" class="px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] bg-white">
                    @foreach ([30 => '30 ngày tới', 60 => '60 ngày tới', 90 => '90 ngày tới', 180 => '180 ngày tới', 365 => '365 ngày tới'] as $d => $label)
                        <option value="{{ $d }}" @selected($forecast['days'] === $d)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="scenario" class="px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] bg-white">
                    <option value="baseline" @selected($forecast['scenario'] === 'baseline')>Kịch bản cơ sở (100%)</option>
                    <option value="conservative" @selected($forecast['scenario'] === 'conservative')>Thận trọng (Thu 90% / Chi 110%)</option>
                    <option value="stress" @selected($forecast['scenario'] === 'stress')>Kiểm tra sức chịu đựng (Thu 70% / Chi 125%)</option>
                </select>
                <button type="submit" class="px-4 py-2 text-sm font-medium bg-[#2563EB] hover:bg-[#1D4ED8] text-white rounded-[8px]">
                    Cập nhật dự báo
                </button>
            </form>
        </div>

        @if ($forecast['has_deficit_risk'])
            <div class="bg-[#FEF2F2] border border-[#FECACA] rounded-[12px] p-4 flex items-start gap-3">
                <i data-lucide="alert-triangle" class="w-5 h-5 text-[#DC2626] shrink-0 mt-0.5"></i>
                <div>
                    <h3 class="text-sm font-semibold text-[#991B1B]">Cảnh báo nguy cơ thiếu hụt dòng tiền</h3>
                    <p class="text-xs text-[#B91C1C] mt-0.5 privacy-sensitive">
                        Số dư dự kiến có thể chạm đáy {{ \App\Services\MoneyFormatter::format($forecast['min_balance']) }}
                        vào ngày {{ \Carbon\Carbon::parse($forecast['min_balance_date'])->format('d/m/Y') }}.
                    </p>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs">
                <p class="text-xs text-[#64748B]">Tiền Khả Dụng Hiện Tại</p>
                <p class="mt-1.5 text-lg font-bold text-[#0F172A] tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($forecast['starting_cash']) }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs">
                <p class="text-xs text-[#64748B]">Thu Dự Kiến</p>
                <p class="mt-1.5 text-lg font-bold text-[#16A34A] tabular-nums privacy-sensitive">+{{ \App\Services\MoneyFormatter::format($forecast['total_inflow']) }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs">
                <p class="text-xs text-[#64748B]">Chi &amp; Nghĩa Vụ Dự Kiến</p>
                <p class="mt-1.5 text-lg font-bold text-[#DC2626] tabular-nums privacy-sensitive">-{{ \App\Services\MoneyFormatter::format($forecast['total_outflow']) }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs">
                <p class="text-xs text-[#64748B]">Số Dư Cuối Kỳ Dự Kiến</p>
                <p class="mt-1.5 text-lg font-bold tabular-nums privacy-sensitive {{ $forecast['ending_balance'] >= 0 ? 'text-[#2563EB]' : 'text-[#DC2626]' }}">
                    {{ \App\Services\MoneyFormatter::format($forecast['ending_balance']) }}
                </p>
            </div>
        </div>

        @if (count($forecast['series']) > 0)
            @php
                $forecastPayload = [
                    'labels' => array_map(fn ($r) => \Carbon\Carbon::parse($r['date'])->format('d/m'), $forecast['series']),
                    'values' => array_column($forecast['series'], 'balance'),
                ];
            @endphp
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <h2 class="text-base font-semibold text-[#0F172A] mb-3">Biểu Đồ Dự Báo Số Dư ({{ $forecast['days'] }} ngày)</h2>
                <div class="h-64 privacy-sensitive">
                    <canvas data-moneyapp-chart="forecast-line" data-chart-payload='@json($forecastPayload)'></canvas>
                </div>
            </div>
        @endif

        <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
            <h2 class="text-base font-semibold text-[#0F172A] mb-4">Các Khoản Dự Kiến Sắp Tới</h2>
            <div class="divide-y divide-[#F1F5F9]">
                @forelse ($forecast['upcoming_events'] as $event)
                    <div class="py-3 flex items-center justify-between gap-4">
                        <div>
                            <div class="text-sm font-medium text-[#0F172A]">{{ $event['title'] }}</div>
                            <div class="text-xs text-[#64748B]">{{ \Carbon\Carbon::parse($event['date'])->format('d/m/Y') }} · Nguồn: {{ $event['source'] }}</div>
                        </div>
                        <div class="text-sm font-semibold tabular-nums privacy-sensitive {{ $event['direction'] === 'inflow' ? 'text-[#16A34A]' : 'text-[#DC2626]' }}">
                            {{ $event['direction'] === 'inflow' ? '+' : '-' }}{{ \App\Services\MoneyFormatter::format($event['amount']) }}
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-[#64748B]">Không có nghĩa vụ hay khoản định kỳ nào trong khoảng dự báo này.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
