<x-app-layout :pageTitle="$pageTitle" heading="Kế Hoạch Tài Chính">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-4">
            @forelse($plans as $plan)
                @php $comp = $comparisons[$plan->id]; @endphp
                <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-[15px] font-semibold text-[#0F172A]">{{ $plan->title }}</h3>
                            <p class="text-[12px] text-[#64748B]">
                                {{ \App\Services\DateBoundaryHelper::formatDate($plan->start_date) }} – {{ \App\Services\DateBoundaryHelper::formatDate($plan->end_date) }}
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] p-3 text-[12px]">
                        <div>
                            <p class="text-[#64748B]">Thu dự kiến / Thực tế</p>
                            <p class="font-semibold mt-0.5">
                                <x-finance.amount-display :amountMinor="$comp['planned_income_minor']" :privacyMode="$privacyMode" />
                                /
                                <x-finance.amount-display :amountMinor="$comp['actual_income_minor']" type="income" :privacyMode="$privacyMode" />
                            </p>
                        </div>
                        <div>
                            <p class="text-[#64748B]">Chi dự kiến / Thực tế</p>
                            <p class="font-semibold mt-0.5">
                                <x-finance.amount-display :amountMinor="$comp['planned_expense_minor']" :privacyMode="$privacyMode" />
                                /
                                <x-finance.amount-display :amountMinor="$comp['actual_expense_minor']" type="expense" :privacyMode="$privacyMode" />
                            </p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('plans.items.store', $plan) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2 pt-2 border-t border-[#E2E8F0]">
                        @csrf
                        <select name="item_type" class="h-8 px-2 text-[12px] border border-[#E2E8F0] rounded-[6px]">
                            @foreach($itemTypes as $it)
                                <option value="{{ $it->value }}">{{ $it->label() }}</option>
                            @endforeach
                        </select>
                        <input name="title" type="text" required placeholder="Khoản dự kiến..." class="h-8 px-2 text-[12px] border border-[#E2E8F0] rounded-[6px]">
                        <input name="amount_input" type="text" required placeholder="Số tiền" class="h-8 px-2 text-[12px] tabular-nums text-right border border-[#E2E8F0] rounded-[6px]">
                        <div class="flex gap-1">
                            <input name="planned_date" type="date" value="{{ $plan->start_date->toDateString() }}" required class="h-8 px-1.5 text-[12px] border border-[#E2E8F0] rounded-[6px] flex-1 min-w-0">
                            <x-ui.button type="submit" size="sm">+</x-ui.button>
                        </div>
                    </form>
                </div>
            @empty
                <x-ui.empty-state
                    icon="clipboard-list"
                    title="Chưa Có Kế Hoạch Tài Chính"
                    description="Tạo kế hoạch thu chi cho tháng hoặc quý để so sánh dự kiến và thực tế."
                />
            @endforelse
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4 h-fit">
            <h2 class="text-[14px] font-semibold mb-3">Tạo Kế Hoạch Mới</h2>
            <form method="POST" action="{{ route('plans.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Tên kế hoạch *</label>
                    <input name="title" type="text" required placeholder="VD: Kế hoạch Tháng 12/2026" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                </div>
                <input type="hidden" name="period_type" value="monthly">
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Từ ngày *</label>
                    <input name="start_date" type="date" value="{{ $defaultStart }}" required class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Đến ngày *</label>
                    <input name="end_date" type="date" value="{{ $defaultEnd }}" required class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                </div>
                <x-ui.button type="submit" class="w-full">Tạo Kế Hoạch</x-ui.button>
            </form>
        </div>
    </div>
</x-app-layout>
