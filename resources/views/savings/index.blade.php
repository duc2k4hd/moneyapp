<x-app-layout :title="$pageTitle">
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-[#0F172A]">Tiết Kiệm &amp; Mục Tiêu Tài Chính</h1>
                <p class="text-sm text-[#64748B]">Phân tách rạch ròi quỹ tiết kiệm gắn tài khoản thực và quỹ ảo trích từ ví.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Form tạo mục tiêu mới --}}
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <h2 class="text-base font-semibold text-[#0F172A] mb-4">Tạo Mục Tiêu Mới</h2>
                <form method="POST" action="{{ route('savings.store') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-[#475569] mb-1">Tên mục tiêu</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="VD: Quỹ dự phòng 6 tháng"
                            class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] focus:outline-none focus:border-[#2563EB]">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#475569] mb-1">Loại quỹ</label>
                        <select name="fund_type" required class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] bg-white">
                            <option value="linked_account">Tài khoản tiết kiệm thực (Ghi nhận Ledger)</option>
                            <option value="virtual_allocation">Quỹ ảo trích từ ví (Không đếm trùng tài sản)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#475569] mb-1">Tài khoản gắn kết / Ví nguồn</label>
                        <select name="financial_account_id" required class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] bg-white">
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}">
                                    {{ $account->name }} (Khả dụng chưa phân bổ: {{ \App\Services\MoneyFormatter::format($availableUnallocated[$account->id] ?? 0) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Mục tiêu (₫)</label>
                            <input type="number" name="target_amount" min="1" required value="{{ old('target_amount') }}"
                                class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] tabular-nums">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Dự kiến góp/tháng</label>
                            <input type="number" name="planned_monthly_amount" min="0" value="{{ old('planned_monthly_amount', 0) }}"
                                class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] tabular-nums">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Lãi suất (bps, 600 = 6%)</label>
                            <input type="number" name="interest_rate_bps" min="0" value="{{ old('interest_rate_bps', 0) }}"
                                class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] tabular-nums">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Ngày mục tiêu</label>
                            <input type="date" name="target_date" value="{{ old('target_date') }}"
                                class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px]">
                        </div>
                    </div>
                    <button type="submit" class="w-full py-2.5 px-4 bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-medium rounded-[8px] transition-colors">
                        Tạo Mục Tiêu
                    </button>
                </form>
            </div>

            {{-- Danh sách mục tiêu --}}
            <div class="lg:col-span-2 space-y-4">
                @forelse ($goals as $goal)
                    @php
                        $balance = $goal->effectiveBalance();
                        $pct = $goal->progressPercent();
                        $monthsLeft = $goal->estimatedMonthsToTarget();
                    @endphp
                    <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h3 class="text-base font-semibold text-[#0F172A]">{{ $goal->name }}</h3>
                                    <span class="px-2 py-0.5 text-[11px] font-medium rounded-full {{ $goal->fund_type === \App\Enums\SavingFundType::LinkedAccount ? 'bg-[#DBEAFE] text-[#1D4ED8]' : 'bg-[#F1F5F9] text-[#475569]' }}">
                                        {{ $goal->fund_type->label() }}
                                    </span>
                                    <span class="px-2 py-0.5 text-[11px] font-medium rounded-full {{ $goal->status === \App\Enums\GoalStatus::Completed ? 'bg-[#DCFCE7] text-[#15803D]' : 'bg-[#FEF3C7] text-[#B45309]' }}">
                                        {{ $goal->status->label() }}
                                    </span>
                                </div>
                                <p class="text-xs text-[#64748B] mt-1">
                                    Tài khoản: {{ $goal->financialAccount?->name ?? '—' }}
                                    @if ($monthsLeft !== null)
                                        · Ước tính đạt sau: <strong>{{ $monthsLeft }} tháng</strong>
                                    @endif
                                </p>
                            </div>
                            <div class="text-left sm:text-right">
                                <div class="text-base font-bold text-[#0F172A] tabular-nums privacy-sensitive">
                                    {{ \App\Services\MoneyFormatter::format($balance) }} / {{ \App\Services\MoneyFormatter::format($goal->target_amount) }}
                                </div>
                                <div class="text-xs font-medium text-[#2563EB] tabular-nums">{{ $pct }}% hoàn thành</div>
                            </div>
                        </div>

                        <div class="w-full h-2.5 bg-[#F1F5F9] rounded-full overflow-hidden">
                            <div class="h-full rounded-full {{ $pct >= 100 ? 'bg-[#16A34A]' : 'bg-[#2563EB]' }}" style="width: {{ $pct }}%"></div>
                        </div>

                        @if ($goal->fund_type === \App\Enums\SavingFundType::LinkedAccount)
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2 border-t border-[#F1F5F9]">
                                <form method="POST" action="{{ route('savings.deposit', $goal) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <select name="source_account_id" required class="flex-1 min-w-[120px] px-2.5 py-1.5 text-xs border border-[#E2E8F0] rounded-[6px] bg-white">
                                        @foreach ($accounts as $acc)
                                            @if ($acc->id !== $goal->financial_account_id)
                                                <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                    <input type="number" name="amount" min="1" required placeholder="Số tiền nạp" class="w-28 px-2.5 py-1.5 text-xs border border-[#E2E8F0] rounded-[6px] tabular-nums">
                                    <input type="hidden" name="occurred_date" value="{{ $today }}">
                                    <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-[#2563EB] text-white rounded-[6px] hover:bg-[#1D4ED8]">Nạp sổ</button>
                                </form>

                                <form method="POST" action="{{ route('savings.interest', $goal) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <input type="number" name="amount" min="1" required placeholder="Tiền lãi (₫)" class="flex-1 min-w-[110px] px-2.5 py-1.5 text-xs border border-[#E2E8F0] rounded-[6px] tabular-nums">
                                    <input type="hidden" name="occurred_date" value="{{ $today }}">
                                    <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-[#16A34A] text-white rounded-[6px] hover:bg-[#15803D]">Ghi lãi</button>
                                </form>
                            </div>
                        @else
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2 border-t border-[#F1F5F9]">
                                <form method="POST" action="{{ route('savings.allocate', $goal) }}" class="flex items-center gap-2">
                                    @csrf
                                    <input type="number" name="amount" min="1" required placeholder="Trích thêm từ ví" class="flex-1 px-2.5 py-1.5 text-xs border border-[#E2E8F0] rounded-[6px] tabular-nums">
                                    <input type="hidden" name="occurred_date" value="{{ $today }}">
                                    <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-[#2563EB] text-white rounded-[6px] hover:bg-[#1D4ED8]">Trích quỹ ảo</button>
                                </form>

                                <form method="POST" action="{{ route('savings.release', $goal) }}" class="flex items-center gap-2">
                                    @csrf
                                    <input type="number" name="amount" min="1" required placeholder="Rút về ví nguồn" class="flex-1 px-2.5 py-1.5 text-xs border border-[#E2E8F0] rounded-[6px] tabular-nums">
                                    <input type="hidden" name="occurred_date" value="{{ $today }}">
                                    <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-[#475569] text-white rounded-[6px] hover:bg-[#334155]">Giải phóng</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-8 text-center text-sm text-[#64748B]">
                        Chưa có mục tiêu tiết kiệm nào. Hãy tạo mục tiêu đầu tiên ở cột bên trái.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
