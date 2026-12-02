<x-app-layout :pageTitle="$pageTitle" heading="Giao Dịch Định Kỳ">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-4">
            @if($pendingOccurrences->isNotEmpty())
                <div class="bg-[#FFFBEB] border border-[#FDE68A] rounded-[6px] p-4 space-y-2.5">
                    <h2 class="text-[14px] font-semibold text-[#92400E]">Kỳ Phát Sinh Chờ Xác Nhận ({{ $pendingOccurrences->count() }})</h2>
                    @foreach($pendingOccurrences as $occ)
                        <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-[13px] font-medium text-[#0F172A]">{{ $occ->rule->title }}</p>
                                <p class="text-[11px] text-[#64748B]">Ngày {{ \App\Services\DateBoundaryHelper::formatDate($occ->scheduled_date) }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-finance.amount-display :amountMinor="$occ->expected_amount_minor" :privacyMode="$privacyMode" />
                                <form method="POST" action="{{ route('recurring.occurrences.confirm', $occ) }}">
                                    @csrf
                                    <x-ui.button type="submit" size="sm">Xác Nhận</x-ui.button>
                                </form>
                                <form method="POST" action="{{ route('recurring.occurrences.skip', $occ) }}">
                                    @csrf
                                    <x-ui.button type="submit" variant="secondary" size="sm">Bỏ Qua</x-ui.button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="bg-white border border-[#E2E8F0] rounded-[6px] divide-y divide-[#E2E8F0]">
                @forelse($rules as $rule)
                    <div class="p-3.5 flex items-center justify-between gap-3">
                        <div>
                            <p class="text-[14px] font-medium text-[#0F172A]">{{ $rule->title }}</p>
                            <p class="text-[12px] text-[#64748B]">
                                {{ $rule->frequency->label() }} · {{ $rule->status->label() }}
                                @if($rule->next_run_date)
                                    · Kỳ tiếp: {{ \App\Services\DateBoundaryHelper::formatDate($rule->next_run_date) }}
                                @endif
                            </p>
                        </div>
                        <x-finance.amount-display
                            :amountMinor="$rule->amount_minor"
                            :type="$rule->transaction_type === \App\Enums\TransactionType::Income ? 'income' : 'expense'"
                            :privacyMode="$privacyMode"
                        />
                    </div>
                @empty
                    <div class="p-6 text-center text-[13px] text-[#64748B]">Chưa có quy tắc định kỳ nào.</div>
                @endforelse
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4 h-fit">
            <h2 class="text-[14px] font-semibold mb-3">Tạo Quy Tắc Định Kỳ</h2>
            <form method="POST" action="{{ route('recurring.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Tên khoản định kỳ *</label>
                    <input name="title" type="text" required placeholder="VD: Nhận lương, Tiền thuê nhà" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <select name="transaction_type" class="h-9 px-2 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                        <option value="expense">Khoản chi</option>
                        <option value="income">Khoản thu</option>
                    </select>
                    <select name="frequency" class="h-9 px-2 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                        @foreach($frequencies as $f)
                            <option value="{{ $f->value }}" @selected($f === \App\Enums\RecurrenceFrequency::Monthly)>{{ $f->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Số tiền (VND) *</label>
                    <input name="amount_input" type="text" required class="w-full h-9 px-3 text-[13px] tabular-nums text-right border border-[#E2E8F0] rounded-[6px]">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Ví tiền *</label>
                    <select name="account_id" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Ngày bắt đầu *</label>
                    <input name="start_date" type="date" value="{{ $defaultDate }}" required class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                </div>
                <label class="flex items-center gap-2 text-[13px] cursor-pointer">
                    <input type="checkbox" name="is_end_of_month" value="1">
                    <span>Luôn chạy vào ngày cuối tháng</span>
                </label>
                <x-ui.button type="submit" class="w-full">Lưu Quy Tắc</x-ui.button>
            </form>
        </div>
    </div>
</x-app-layout>
