<x-app-layout :pageTitle="$pageTitle" heading="Quản Lý Thẻ Tín Dụng">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-3">
            @forelse($cards as $card)
                @php
                    $debt = $card->currentDebtMinor();
                    $avail = $card->availableLimitMinor();
                @endphp
                <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4 space-y-3">
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="text-[14px] font-semibold text-[#0F172A]">{{ $card->financialAccount->name }} (••{{ $card->last_four }})</h3>
                            <p class="text-[12px] text-[#64748B]">{{ $card->bank_name }} · Sao kê ngày {{ $card->statement_day }} · Hạn trả ngày {{ $card->payment_due_day }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[12px] text-[#64748B]">Dư nợ hiện tại</p>
                            <p class="text-[16px] font-bold">
                                <x-finance.amount-display :amountMinor="$debt" :type="$debt > 0 ? 'expense' : 'neutral'" :privacyMode="$privacyMode" />
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-[12px] text-[#64748B]">
                        <span>Hạn mức: <x-finance.amount-display :amountMinor="$card->credit_limit_minor" :privacyMode="$privacyMode" /></span>
                        <span>Còn lại: <x-finance.amount-display :amountMinor="$avail" :privacyMode="$privacyMode" /></span>
                    </div>

                    @if($debt > 0)
                        <form method="POST" action="{{ route('credit-cards.pay', $card) }}" class="flex flex-wrap items-center gap-2 pt-2 border-t border-[#E2E8F0]">
                            @csrf
                            <input name="amount_input" type="text" value="{{ \App\Services\MoneyFormatter::format($debt) }}" required class="h-8 px-2 text-[12px] tabular-nums text-right border border-[#E2E8F0] rounded-[6px] w-32">
                            <select name="source_account_id" class="h-8 px-2 text-[12px] border border-[#E2E8F0] rounded-[6px] flex-1">
                                @foreach($paymentAccounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                @endforeach
                            </select>
                            <x-ui.button type="submit" size="sm">Thanh Toán Thẻ</x-ui.button>
                        </form>
                    @endif
                </div>
            @empty
                <x-ui.empty-state icon="credit-card" title="Chưa Có Thẻ Tín Dụng" description="Hạn mức thẻ tín dụng không tính vào tiền khả dụng; chi phí ghi nhận ngay khi quẹt thẻ." />
            @endforelse
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4 h-fit">
            <h2 class="text-[14px] font-semibold mb-3">Thêm Thẻ Tín Dụng</h2>
            <form method="POST" action="{{ route('credit-cards.store') }}" class="space-y-3">
                @csrf
                <input name="name" type="text" required placeholder="Tên thẻ (VD: Techcombank Visa)" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                <input name="bank_name" type="text" required placeholder="Ngân hàng phát hành" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                <div class="grid grid-cols-2 gap-2">
                    <input name="last_four" type="text" maxlength="4" required placeholder="4 số cuối" class="h-9 px-3 text-[13px] tabular-nums border border-[#E2E8F0] rounded-[6px]">
                    <input name="credit_limit_input" type="text" required placeholder="Hạn mức" class="h-9 px-3 text-[13px] tabular-nums text-right border border-[#E2E8F0] rounded-[6px]">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input name="statement_day" type="number" min="1" max="28" value="20" required placeholder="Ngày sao kê" class="h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                    <input name="payment_due_day" type="number" min="1" max="28" value="5" required placeholder="Ngày thanh toán" class="h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                </div>
                <x-ui.button type="submit" class="w-full">Lưu Thẻ</x-ui.button>
            </form>
        </div>
    </div>
</x-app-layout>
