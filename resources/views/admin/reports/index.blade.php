<x-app-layout :title="$pageTitle" heading="Báo Cáo &amp; Giám Sát Đội Nhóm">
    <div class="space-y-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-[#0F172A]">Tổng Hợp Hoạt Động &amp; Thu Chi Đội Nhóm</h2>
                <p class="text-sm text-[#64748B]">Kỳ báo cáo: <strong>{{ $summary['period_label'] }}</strong> ({{ $summary['start_date'] }} → {{ $summary['end_date'] }})</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                {{-- Chuyển nhanh Ngày / Tuần / Tháng --}}
                <div class="inline-flex rounded-[8px] border border-[#E2E8F0] bg-white p-0.5">
                    @foreach (['day' => 'Ngày', 'week' => 'Tuần', 'month' => 'Tháng'] as $pKey => $pLabel)
                        <a href="{{ route('admin.reports.index', ['period' => $pKey, 'date' => $selectedDate, 'user_id' => $selectedMemberId]) }}"
                           class="px-3 py-1.5 text-xs font-medium rounded-[6px] {{ $summary['period'] === $pKey ? 'bg-[#2563EB] text-white' : 'text-[#475569] hover:bg-[#F1F5F9]' }}">
                            {{ $pLabel }}
                        </a>
                    @endforeach
                </div>

                <form method="GET" action="{{ route('admin.reports.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="period" value="{{ $summary['period'] }}">
                    <input type="date" name="date" value="{{ $selectedDate }}" class="px-2.5 py-1.5 text-xs bg-white border border-[#E2E8F0] rounded-[8px]">
                    <select name="user_id" class="px-2.5 py-1.5 text-xs bg-white border border-[#E2E8F0] rounded-[8px]">
                        <option value="">Tất cả thành viên</option>
                        @foreach ($allMembers as $m)
                            <option value="{{ $m->id }}" @selected($selectedMemberId === $m->id)>{{ $m->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-[#2563EB] hover:bg-[#1D4ED8] text-white rounded-[8px] cursor-pointer">
                        Xem
                    </button>
                </form>
            </div>
        </div>

        {{-- KPI tổng hợp toàn đội nhóm --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs">
                <p class="text-xs text-[#64748B]">Tổng Thu Cả Nhóm</p>
                <p class="mt-1.5 text-lg font-bold text-[#16A34A] tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($summary['totals']['income']) }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs">
                <p class="text-xs text-[#64748B]">Tổng Chi Cả Nhóm</p>
                <p class="mt-1.5 text-lg font-bold text-[#DC2626] tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($summary['totals']['expense']) }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs">
                <p class="text-xs text-[#64748B]">Chênh Lệch Thu Chi</p>
                <p class="mt-1.5 text-lg font-bold tabular-nums privacy-sensitive {{ $summary['totals']['net'] >= 0 ? 'text-[#2563EB]' : 'text-[#DC2626]' }}">
                    {{ \App\Services\MoneyFormatter::format($summary['totals']['net']) }}
                </p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs">
                <p class="text-xs text-[#64748B]">Tổng Tiền Khả Dụng</p>
                <p class="mt-1.5 text-lg font-bold text-[#0F172A] tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($summary['totals']['available_cash']) }}</p>
            </div>
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs">
                <p class="text-xs text-[#64748B]">Số Giao Dịch Trong Kỳ</p>
                <p class="mt-1.5 text-lg font-bold text-[#0F172A] tabular-nums">{{ number_format($summary['totals']['tx_count']) }}</p>
            </div>
        </div>

        {{-- Bảng báo cáo theo từng thành viên --}}
        <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
            <h3 class="text-base font-semibold text-[#0F172A] mb-4">Chi Tiết Theo Từng Thành Viên</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-[#64748B] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-2.5 pr-4">Thành viên</th>
                            <th class="py-2.5 px-3 text-right">Giao dịch</th>
                            <th class="py-2.5 px-3 text-right">Thu nhập</th>
                            <th class="py-2.5 px-3 text-right">Chi tiêu</th>
                            <th class="py-2.5 px-3 text-right">Chênh lệch</th>
                            <th class="py-2.5 px-3 text-right">Tiền khả dụng</th>
                            <th class="py-2.5 pl-3 text-right">Giám sát</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1F5F9]">
                        @foreach ($summary['per_member'] as $row)
                            @php $u = $row['user']; @endphp
                            <tr>
                                <td class="py-3 pr-4">
                                    <div class="font-medium text-[#0F172A]">{{ $u->name }}</div>
                                    <div class="text-xs text-[#64748B]">{{ $u->email }}</div>
                                </td>
                                <td class="py-3 px-3 text-right tabular-nums">{{ $row['tx_count'] }}</td>
                                <td class="py-3 px-3 text-right text-[#16A34A] tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($row['income']) }}</td>
                                <td class="py-3 px-3 text-right text-[#DC2626] tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($row['expense']) }}</td>
                                <td class="py-3 px-3 text-right font-semibold tabular-nums privacy-sensitive {{ $row['net'] >= 0 ? 'text-[#2563EB]' : 'text-[#DC2626]' }}">
                                    {{ \App\Services\MoneyFormatter::format($row['net']) }}
                                </td>
                                <td class="py-3 px-3 text-right font-medium text-[#0F172A] tabular-nums privacy-sensitive">{{ \App\Services\MoneyFormatter::format($row['available_cash']) }}</td>
                                <td class="py-3 pl-3 text-right">
                                    @if (! $u->is_admin)
                                        <form method="POST" action="{{ route('admin.users.impersonate', $u) }}">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 text-xs font-medium bg-[#EFF6FF] text-[#2563EB] hover:bg-[#DBEAFE] rounded-[6px] cursor-pointer">
                                                Vào xem
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-[#94A3B8]">Admin</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- 2 cột: Giao dịch mới nhất của mọi người & Nhật ký thao tác hệ thống --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <h3 class="text-base font-semibold text-[#0F172A] mb-4">Giao Dịch Phát Sinh Trong Kỳ</h3>
                <div class="divide-y divide-[#F1F5F9]">
                    @forelse ($summary['recent_transactions'] as $tx)
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-medium text-[#0F172A] truncate">{{ $tx->title }}</div>
                                <div class="text-xs text-[#64748B]">
                                    <strong class="text-[#334155]">{{ $tx->user?->name }}</strong>
                                    · {{ $tx->effective_date->format('d/m/Y') }}
                                    · {{ $tx->category?->name ?? $tx->type->label() }}
                                </div>
                            </div>
                            <div class="text-sm font-semibold tabular-nums shrink-0 privacy-sensitive {{ $tx->type === \App\Enums\TransactionType::Income ? 'text-[#16A34A]' : 'text-[#DC2626]' }}">
                                {{ \App\Services\MoneyFormatter::format($tx->amount_minor) }}
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-sm text-[#64748B]">Chưa có giao dịch nào trong kỳ này.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-semibold text-[#0F172A]">Mọi Người Vừa Làm Gì (Hoạt Động Gần Nhất)</h3>
                    <a href="{{ route('audit-logs.index') }}" class="text-xs font-medium text-[#2563EB] hover:underline">Xem toàn bộ</a>
                </div>
                <div class="divide-y divide-[#F1F5F9]">
                    @forelse ($summary['recent_activities'] as $act)
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm text-[#0F172A]">
                                    <span class="font-semibold">{{ $act->user?->name ?? 'Hệ thống' }}</span>
                                    <span class="ml-1 px-2 py-0.5 text-[11px] rounded-full bg-[#F1F5F9] text-[#334155]">{{ $act->action }}</span>
                                </div>
                                <div class="text-xs text-[#64748B] mt-0.5">
                                    {{ $act->auditable_type ? class_basename($act->auditable_type).' #'.$act->auditable_id : '' }}
                                    · IP: {{ $act->ip_address ?? '—' }}
                                </div>
                            </div>
                            <div class="text-xs text-[#64748B] whitespace-nowrap tabular-nums">
                                {{ $act->created_at?->format('d/m H:i') }}
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-sm text-[#64748B]">Chưa có hoạt động nào được ghi nhận.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
