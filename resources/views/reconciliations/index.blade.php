<x-app-layout :title="$pageTitle">
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-bold text-[#0F172A]">Đối Soát Số Dư Thực Tế</h1>
            <p class="text-sm text-[#64748B]">So sánh số dư sao kê ngân hàng / ví với số dư sổ cái Ledger và tạo bút toán điều chỉnh khi cần thiết.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <h2 class="text-base font-semibold text-[#0F172A] mb-4">Thực Hiện Đối Soát</h2>
                <form method="POST" action="{{ route('reconciliations.store') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-[#475569] mb-1">Tài khoản đối soát</label>
                        <select name="financial_account_id" required class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] bg-white">
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}">
                                    {{ $acc->name }} (Hệ thống: {{ \App\Services\MoneyFormatter::format($acc->currentBalanceMinor()) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#475569] mb-1">Ngày đối soát</label>
                        <input type="date" name="reconciled_date" value="{{ $today }}" required class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px]">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#475569] mb-1">Số dư thực tế trên sao kê (₫)</label>
                        <input type="number" name="statement_balance_minor" required class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] tabular-nums">
                    </div>
                    <label class="flex items-center gap-2 text-xs text-[#334155]">
                        <input type="checkbox" name="create_adjustment" value="1" class="rounded border-[#CBD5E1]">
                        Tự động tạo bút toán điều chỉnh (Balance Adjustment) nếu có chênh lệch
                    </label>
                    <div>
                        <label class="block text-xs font-medium text-[#475569] mb-1">Ghi chú</label>
                        <input type="text" name="notes" placeholder="VD: Đối soát cuối tháng" class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px]">
                    </div>
                    <button type="submit" class="w-full py-2.5 px-4 bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-medium rounded-[8px]">
                        Chạy Đối Soát
                    </button>
                </form>
            </div>

            <div class="lg:col-span-2 bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <h2 class="text-base font-semibold text-[#0F172A] mb-4">Lịch Sử Đối Soát</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs uppercase text-[#64748B] border-b border-[#E2E8F0]">
                            <tr>
                                <th class="py-2 pr-4">Ngày / Tài khoản</th>
                                <th class="py-2 px-4 text-right">Sao kê</th>
                                <th class="py-2 px-4 text-right">Hệ thống</th>
                                <th class="py-2 px-4 text-right">Chênh lệch</th>
                                <th class="py-2 pl-4 text-right">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F1F5F9]">
                            @forelse ($reconciliations as $rec)
                                <tr>
                                    <td class="py-3 pr-4">
                                        <div class="font-medium text-[#0F172A]">{{ $rec->financialAccount?->name }}</div>
                                        <div class="text-xs text-[#64748B]">{{ $rec->reconciled_date->format('d/m/Y') }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-right tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($rec->statement_balance_minor) }}</td>
                                    <td class="py-3 px-4 text-right tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($rec->system_balance_minor) }}</td>
                                    <td class="py-3 px-4 text-right font-semibold tabular-nums privacy-sensitive {{ $rec->difference_minor === 0 ? 'text-[#16A34A]' : 'text-[#DC2626]' }}">
                                        {{ \App\Services\MoneyFormatter::format($rec->difference_minor) }}
                                    </td>
                                    <td class="py-3 pl-4 text-right">
                                        <span class="px-2 py-0.5 text-xs rounded-full {{ $rec->status === 'matched' ? 'bg-[#DCFCE7] text-[#15803D]' : ($rec->status === 'adjusted' ? 'bg-[#DBEAFE] text-[#1D4ED8]' : 'bg-[#FEF3C7] text-[#B45309]') }}">
                                            {{ $rec->status === 'matched' ? 'Khớp hoàn toàn' : ($rec->status === 'adjusted' ? 'Đã điều chỉnh' : 'Chờ xử lý') }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-[#64748B]">Chưa có lần đối soát nào.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
