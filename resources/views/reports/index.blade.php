<x-app-layout :title="$pageTitle">
    <div class="space-y-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-[#0F172A]">Báo Cáo Thu Chi &amp; Bất Thường</h1>
                <p class="text-sm text-[#64748B]">Tổng hợp thu nhập thực, chi tiêu ròng sau hoàn tiền, tỷ lệ tiết kiệm và cảnh báo chi tiêu đột biến.</p>
            </div>
            <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="date" name="start_date" value="{{ $report['start_date'] }}" class="px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] bg-white">
                <span class="text-sm text-[#64748B]">đến</span>
                <input type="date" name="end_date" value="{{ $report['end_date'] }}" class="px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] bg-white">
                <button type="submit" class="px-4 py-2 text-sm font-medium bg-[#2563EB] hover:bg-[#1D4ED8] text-white rounded-[8px]">
                    Xem báo cáo
                </button>
            </form>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <p class="text-xs text-[#64748B]">Tổng Thu Nhập</p>
                <p class="mt-2 text-2xl font-bold text-[#16A34A] tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($report['total_income']) }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <p class="text-xs text-[#64748B]">Tổng Chi Tiêu Ròng</p>
                <p class="mt-2 text-2xl font-bold text-[#DC2626] tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($report['total_expense']) }}</p>
                @if ($report['total_refund'] > 0)
                    <p class="mt-1 text-xs text-[#64748B] privacy-sensitive">Đã trừ hoàn tiền: {{ \App\Services\MoneyFormatter::format($report['total_refund']) }}</p>
                @endif
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <p class="text-xs text-[#64748B]">Chênh Lệch Thu Chi</p>
                <p class="mt-2 text-2xl font-bold tabular-nums privacy-sensitive {{ $report['net_savings'] >= 0 ? 'text-[#2563EB]' : 'text-[#DC2626]' }}">
                    {{ \App\Services\MoneyFormatter::format($report['net_savings']) }}
                </p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <p class="text-xs text-[#64748B]">Tỷ Lệ Tiết Kiệm</p>
                <p class="mt-2 text-2xl font-bold text-[#0F172A] tabular-nums">
                    {{ $report['savings_rate'] !== null ? $report['savings_rate'] . '%' : '—' }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs space-y-5">
                <h2 class="text-base font-semibold text-[#0F172A]">Cơ Cấu Chi Tiêu Theo Danh Mục</h2>
                @if (count($report['expense_by_category']) > 0)
                    @php
                        $donutPayload = [
                            'labels' => array_column($report['expense_by_category'], 'category_name'),
                            'values' => array_column($report['expense_by_category'], 'total_amount'),
                        ];
                    @endphp
                    <div class="h-60 privacy-sensitive">
                        <canvas data-moneyapp-chart="expense-donut" data-chart-payload='@json($donutPayload)'></canvas>
                    </div>
                @endif
                <div class="space-y-3">
                    @forelse ($report['expense_by_category'] as $cat)
                        @php
                            $share = $report['gross_expense'] > 0 ? round(($cat['total_amount'] * 100) / $report['gross_expense'], 1) : 0;
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-sm mb-1">
                                <span class="font-medium text-[#0F172A]">{{ $cat['category_name'] }}</span>
                                <span class="tabular-nums text-[#475569] privacy-sensitive">{{ \App\Services\MoneyFormatter::format($cat['total_amount']) }} ({{ $share }}%)</span>
                            </div>
                            <div class="w-full h-2 bg-[#F1F5F9] rounded-full overflow-hidden">
                                <div class="h-full bg-[#2563EB] rounded-full" style="width: {{ min(100, $share) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-[#64748B]">Chưa có khoản chi tiêu nào trong kỳ này.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <h2 class="text-base font-semibold text-[#0F172A] mb-4">Cảnh Báo Bất Thường</h2>
                <div class="space-y-3">
                    @forelse ($report['anomalies'] as $item)
                        <div class="p-3 rounded-[8px] border border-[#FED7AA] bg-[#FFF7ED]">
                            <div class="text-sm font-semibold text-[#9A3412]">{{ $item['title'] }}</div>
                            <div class="text-xs text-[#C2410C] mt-0.5">{{ $item['detail'] }}</div>
                        </div>
                    @empty
                        <div class="p-4 rounded-[8px] border border-[#E2E8F0] bg-[#F8FAFC] text-sm text-[#64748B]">
                            Không phát hiện khoản chi tăng đột biến hoặc giao dịch nghi trùng trong kỳ.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
