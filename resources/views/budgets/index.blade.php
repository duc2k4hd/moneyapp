<x-app-layout :pageTitle="$pageTitle" heading="Quản Lý Ngân Sách">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-3">
            @forelse($items as $row)
                @php
                    $b = $row['budget'];
                    $p = $row['period'];
                    $e = $row['eval'];
                    $pct = $e['utilization_pct'] !== null ? min(100, (float) $e['utilization_pct']) : 0;
                    $barColor = match($e['status_level']) {
                        'exceeded' => 'bg-[#DC2626]',
                        'warning' => 'bg-[#D97706]',
                        default => 'bg-[#2563EB]',
                    };
                @endphp
                <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-[14px] font-semibold text-[#0F172A]">{{ $b->name }}</h3>
                            <p class="text-[11px] text-[#64748B]">
                                {{ $b->period_type->label() }} · {{ \App\Services\DateBoundaryHelper::formatDate($p->period_start) }} – {{ \App\Services\DateBoundaryHelper::formatDate($p->period_end) }}
                            </p>
                        </div>
                        <div class="text-right text-[13px] tabular-nums">
                            <x-finance.amount-display :amountMinor="$e['spent_minor']" :privacyMode="$privacyMode" />
                            <span class="text-[#64748B]">/</span>
                            <x-finance.amount-display :amountMinor="$e['effective_limit_minor']" :privacyMode="$privacyMode" />
                        </div>
                    </div>

                    <div class="w-full h-2.5 bg-[#E2E8F0] rounded-full overflow-hidden">
                        <div class="h-full {{ $barColor }}" style="width: {{ $pct }}%"></div>
                    </div>

                    <div class="flex items-center justify-between text-[12px]">
                        <span class="{{ $e['overspent_minor'] > 0 ? 'text-[#DC2626] font-medium' : 'text-[#64748B]' }}">
                            @if($e['overspent_minor'] > 0)
                                Vượt <x-finance.amount-display :amountMinor="$e['overspent_minor']" type="expense" :privacyMode="$privacyMode" />
                            @else
                                Còn <x-finance.amount-display :amountMinor="$e['remaining_minor']" :privacyMode="$privacyMode" />
                            @endif
                        </span>
                        <span class="tabular-nums font-semibold {{ $e['status_level'] === 'exceeded' ? 'text-[#DC2626]' : 'text-[#0F172A]' }}">
                            {{ $e['utilization_pct'] !== null ? $e['utilization_pct'].'%' : 'Không áp dụng' }}
                        </span>
                    </div>
                </div>
            @empty
                <x-ui.empty-state
                    icon="target"
                    title="Chưa Có Ngân Sách Nào"
                    description="Thiết lập hạn mức chi tiêu theo tháng hoặc theo danh mục để kiểm soát dòng tiền hiệu quả."
                />
            @endforelse
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4 h-fit">
            <h2 class="text-[14px] font-semibold mb-3">Tạo Ngân Sách Mới</h2>
            <form method="POST" action="{{ route('budgets.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Tên ngân sách *</label>
                    <input name="name" type="text" required placeholder="VD: Ăn uống tháng này" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Hạn mức (VND) *</label>
                    <input name="limit_input" type="text" required placeholder="3.000.000" class="w-full h-9 px-3 text-[13px] tabular-nums text-right border border-[#E2E8F0] rounded-[6px]">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Kỳ ngân sách</label>
                    <select name="period_type" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                        @foreach($periodTypes as $pt)
                            <option value="{{ $pt->value }}" @selected($pt === \App\Enums\PlanPeriodType::Monthly)>{{ $pt->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Áp dụng danh mục</label>
                    <select name="category_id" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                        <option value="">Toàn bộ chi tiêu</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Chuyển dư sang kỳ sau</label>
                    <select name="rollover_mode" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                        @foreach($rolloverModes as $rm)
                            <option value="{{ $rm->value }}">{{ $rm->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <x-ui.button type="submit" class="w-full">Lưu Ngân Sách</x-ui.button>
            </form>
        </div>
    </div>
</x-app-layout>
