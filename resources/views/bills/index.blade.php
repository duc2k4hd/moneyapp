<x-app-layout :pageTitle="$pageTitle" heading="Hóa Đơn & Khoản Thanh Toán">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-3">
            @forelse($bills as $bill)
                @php $overdue = $bill->isOverdue($today); @endphp
                <div class="bg-white border {{ $overdue ? 'border-[#FECACA]' : 'border-[#E2E8F0]' }} rounded-[6px] p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="text-[14px] font-semibold text-[#0F172A]">{{ $bill->name }}</h3>
                            <p class="text-[12px] {{ $overdue ? 'text-[#DC2626] font-medium' : 'text-[#64748B]' }}">
                                Hạn: {{ \App\Services\DateBoundaryHelper::formatDate($bill->due_date) }}
                                · {{ $overdue ? 'Quá Hạn' : $bill->status->label() }}
                            </p>
                        </div>
                        <div class="text-right text-[13px]">
                            <p class="font-semibold">
                                <x-finance.amount-display :amountMinor="$bill->remainingAmountMinor()" :privacyMode="$privacyMode" />
                            </p>
                            <p class="text-[11px] text-[#64748B]">
                                Đã trả <x-finance.amount-display :amountMinor="$bill->paid_amount_minor" :privacyMode="$privacyMode" />
                                / <x-finance.amount-display :amountMinor="$bill->targetAmountMinor()" :privacyMode="$privacyMode" />
                            </p>
                        </div>
                    </div>

                    @if($bill->remainingAmountMinor() > 0 && $bill->status !== \App\Enums\BillStatus::Cancelled)
                        <form method="POST" action="{{ route('bills.pay', $bill) }}" class="flex flex-wrap items-center gap-2 pt-2 border-t border-[#E2E8F0]">
                            @csrf
                            <input name="amount_input" type="text" value="{{ \App\Services\MoneyFormatter::format($bill->remainingAmountMinor()) }}" required
                                class="h-8 px-2 text-[12px] tabular-nums text-right border border-[#E2E8F0] rounded-[6px] w-32">
                            <select name="source_account_id" class="h-8 px-2 text-[12px] border border-[#E2E8F0] rounded-[6px] flex-1 min-w-[140px]">
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" @selected($bill->expected_account_id === $acc->id)>{{ $acc->name }}</option>
                                @endforeach
                            </select>
                            <x-ui.button type="submit" size="sm">Thanh Toán</x-ui.button>
                        </form>
                    @endif
                </div>
            @empty
                <x-ui.empty-state
                    icon="receipt"
                    title="Chưa Có Hóa Đơn Nào"
                    description="Thêm các hóa đơn điện, nước, thuê nhà hoặc dịch vụ để nhận nhắc hạn và thanh toán."
                />
            @endforelse
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4 h-fit">
            <h2 class="text-[14px] font-semibold mb-3">Thêm Hóa Đơn Mới</h2>
            <form method="POST" action="{{ route('bills.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Tên hóa đơn *</label>
                    <input name="name" type="text" required placeholder="VD: Tiền điện tháng 12" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Số tiền dự kiến (VND) *</label>
                    <input name="expected_amount_input" type="text" required class="w-full h-9 px-3 text-[13px] tabular-nums text-right border border-[#E2E8F0] rounded-[6px]">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Ngày đến hạn *</label>
                    <input name="due_date" type="date" value="{{ $today }}" required class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Danh mục</label>
                    <select name="category_id" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                        <option value="">— Không chọn —</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <x-ui.button type="submit" class="w-full">Lưu Hóa Đơn</x-ui.button>
            </form>
        </div>
    </div>
</x-app-layout>
