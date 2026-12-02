<x-app-layout :title="$pageTitle">
    <div class="space-y-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-[#0F172A]">Phân Tích Dòng Tiền (Cash Flow)</h1>
                <p class="text-sm text-[#64748B]">Loại trừ tự động các khoản chuyển nội bộ giữa những tài khoản trong phạm vi báo cáo.</p>
            </div>
            <form method="GET" action="{{ route('cash-flow.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="date" name="start_date" value="{{ $analysis['start_date'] }}" class="px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] bg-white">
                <span class="text-sm text-[#64748B]">đến</span>
                <input type="date" name="end_date" value="{{ $analysis['end_date'] }}" class="px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] bg-white">
                <button type="submit" class="px-4 py-2 text-sm font-medium bg-[#2563EB] hover:bg-[#1D4ED8] text-white rounded-[8px]">
                    Lọc kỳ
                </button>
            </form>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs">
                <p class="text-xs text-[#64748B]">Số Dư Đầu Kỳ</p>
                <p class="mt-1.5 text-lg font-bold text-[#0F172A] tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($analysis['opening_balance']) }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs">
                <p class="text-xs text-[#64748B]">Tổng Dòng Tiền Vào</p>
                <p class="mt-1.5 text-lg font-bold text-[#16A34A] tabular-nums privacy-sensitive">+{{ \App\Services\MoneyFormatter::format($analysis['total_inflow']) }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs">
                <p class="text-xs text-[#64748B]">Tổng Dòng Tiền Ra</p>
                <p class="mt-1.5 text-lg font-bold text-[#DC2626] tabular-nums privacy-sensitive">-{{ \App\Services\MoneyFormatter::format($analysis['total_outflow']) }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs">
                <p class="text-xs text-[#64748B]">Dòng Tiền Ròng</p>
                <p class="mt-1.5 text-lg font-bold tabular-nums privacy-sensitive {{ $analysis['net_cash_flow'] >= 0 ? 'text-[#2563EB]' : 'text-[#DC2626]' }}">
                    {{ \App\Services\MoneyFormatter::format($analysis['net_cash_flow']) }}
                </p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs">
                <p class="text-xs text-[#64748B]">Số Dư Cuối Kỳ</p>
                <p class="mt-1.5 text-lg font-bold text-[#0F172A] tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($analysis['closing_balance']) }}</p>
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
            <h2 class="text-base font-semibold text-[#0F172A] mb-4">Biến Động Dòng Tiền Theo Ngày</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-[#64748B] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-2 pr-4">Ngày</th>
                            <th class="py-2 px-4 text-right">Tiền vào</th>
                            <th class="py-2 px-4 text-right">Tiền ra</th>
                            <th class="py-2 px-4 text-right">Ròng</th>
                            <th class="py-2 pl-4 text-right">Số dư cuối ngày</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1F5F9]">
                        @forelse ($analysis['daily_series'] as $row)
                            @if ($row['inflow'] > 0 || $row['outflow'] > 0)
                                <tr>
                                    <td class="py-2.5 pr-4 font-medium text-[#0F172A]">{{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y') }}</td>
                                    <td class="py-2.5 px-4 text-right text-[#16A34A] tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($row['inflow']) }}</td>
                                    <td class="py-2.5 px-4 text-right text-[#DC2626] tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($row['outflow']) }}</td>
                                    <td class="py-2.5 px-4 text-right tabular-nums privacy-sensitive {{ $row['net'] >= 0 ? 'text-[#2563EB]' : 'text-[#DC2626]' }}">{{ \App\Services\MoneyFormatter::format($row['net']) }}</td>
                                    <td class="py-2.5 pl-4 text-right font-semibold text-[#0F172A] tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($row['balance']) }}</td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-[#64748B]">Không có dữ liệu trong kỳ.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
