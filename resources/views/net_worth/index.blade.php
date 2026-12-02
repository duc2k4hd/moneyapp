<x-app-layout :title="$pageTitle">
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-[#0F172A]">Giá Trị Tài Sản Ròng (Net Worth)</h1>
                <p class="text-sm text-[#64748B]">Tính chính xác theo lịch sử Ledger &amp; định giá tài sản tại thời điểm được chọn.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('net-worth.index') }}" class="flex items-center gap-2">
                    <input type="date" name="as_of" value="{{ $asOfDate }}" class="px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] bg-white">
                    <button type="submit" class="px-3 py-2 text-sm font-medium bg-white border border-[#E2E8F0] rounded-[8px] hover:bg-[#F8FAFC]">
                        Tra cứu lịch sử
                    </button>
                </form>
                <form method="POST" action="{{ route('net-worth.snapshots.store') }}">
                    @csrf
                    <input type="hidden" name="snapshot_date" value="{{ $asOfDate }}">
                    <button type="submit" class="px-4 py-2 text-sm font-medium bg-[#2563EB] hover:bg-[#1D4ED8] text-white rounded-[8px]">
                        Chụp Snapshot
                    </button>
                </form>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <p class="text-xs font-medium text-[#64748B]">Tài Sản Ròng ({{ \Carbon\Carbon::parse($asOfDate)->format('d/m/Y') }})</p>
                <p class="mt-2 text-2xl font-bold tabular-nums privacy-sensitive {{ $summary['net_worth'] >= 0 ? 'text-[#2563EB]' : 'text-[#DC2626]' }}">
                    {{ \App\Services\MoneyFormatter::format((int) $summary['net_worth']) }}
                </p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <p class="text-xs font-medium text-[#64748B]">Tổng Tài Sản</p>
                <p class="mt-2 text-2xl font-bold text-[#16A34A] tabular-nums privacy-sensitive">
                    {{ \App\Services\MoneyFormatter::format((int) $summary['total_assets']) }}
                </p>
                <p class="mt-1 text-xs text-[#64748B] privacy-sensitive">
                    TK: {{ \App\Services\MoneyFormatter::format((int) $summary['accounts_total']) }} · Tài sản độc lập: {{ \App\Services\MoneyFormatter::format((int) $summary['standalone_assets_total']) }}
                </p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <p class="text-xs font-medium text-[#64748B]">Tổng Nợ Phải Trả</p>
                <p class="mt-2 text-2xl font-bold text-[#DC2626] tabular-nums privacy-sensitive">
                    {{ \App\Services\MoneyFormatter::format((int) $summary['total_liabilities']) }}
                </p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <p class="text-xs font-medium text-[#64748B]">Tiền Khả Dụng</p>
                <p class="mt-2 text-2xl font-bold text-[#0F172A] tabular-nums privacy-sensitive">
                    {{ \App\Services\MoneyFormatter::format((int) $summary['available_cash']) }}
                </p>
            </div>
        </div>

        @if ($snapshots->count() > 0)
            @php
                $orderedSnaps = $snapshots->sortBy('snapshot_date')->values();
                $nwPayload = [
                    'labels' => $orderedSnaps->map(fn ($s) => $s->snapshot_date->format('d/m/Y'))->all(),
                    'values' => $orderedSnaps->map(fn ($s) => (int) $s->net_worth)->all(),
                ];
            @endphp
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <h2 class="text-base font-semibold text-[#0F172A] mb-3">Biểu Đồ Xu Hướng Tài Sản Ròng</h2>
                <div class="h-60 privacy-sensitive">
                    <canvas data-moneyapp-chart="net-worth-line" data-chart-payload='@json($nwPayload)'></canvas>
                </div>
            </div>
        @endif

        <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
            <h2 class="text-base font-semibold text-[#0F172A] mb-4">Lịch Sử Snapshot Tài Sản Ròng</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-[#64748B] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-2.5 pr-4">Ngày Snapshot</th>
                            <th class="py-2.5 px-4 text-right">Tổng Tài Sản</th>
                            <th class="py-2.5 px-4 text-right">Tổng Nợ</th>
                            <th class="py-2.5 px-4 text-right">Tiền Khả Dụng</th>
                            <th class="py-2.5 pl-4 text-right">Tài Sản Ròng</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1F5F9]">
                        @forelse ($snapshots as $snap)
                            <tr>
                                <td class="py-3 pr-4 font-medium text-[#0F172A]">{{ $snap->snapshot_date->format('d/m/Y') }}</td>
                                <td class="py-3 px-4 text-right text-[#16A34A] tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($snap->total_assets) }}</td>
                                <td class="py-3 px-4 text-right text-[#DC2626] tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($snap->total_liabilities) }}</td>
                                <td class="py-3 px-4 text-right tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($snap->available_cash) }}</td>
                                <td class="py-3 pl-4 text-right font-bold text-[#2563EB] tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($snap->net_worth) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-[#64748B]">Chưa có snapshot nào. Nhấn "Chụp Snapshot" để lưu mốc tài sản ròng.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
