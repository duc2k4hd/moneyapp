<x-app-layout :pageTitle="$pageTitle" heading="Quản Lý Công Nợ">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-3">
            @forelse($debts as $debt)
                <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="text-[11px] font-semibold uppercase {{ $debt->direction === \App\Enums\DebtDirection::Payable ? 'text-[#DC2626]' : 'text-[#16A34A]' }}">
                                {{ $debt->direction->label() }}
                            </span>
                            <h3 class="text-[14px] font-semibold text-[#0F172A]">{{ $debt->name }} ({{ $debt->counterparty_name }})</h3>
                            <p class="text-[12px] text-[#64748B]">{{ $debt->status->label() }}</p>
                        </div>
                        <div class="text-right text-[13px]">
                            <p class="font-bold">
                                <x-finance.amount-display :amountMinor="$debt->remainingPrincipalMinor()" :privacyMode="$privacyMode" />
                            </p>
                            <p class="text-[11px] text-[#64748B]">
                                Gốc: <x-finance.amount-display :amountMinor="$debt->principal_minor" :privacyMode="$privacyMode" />
                            </p>
                        </div>
                    </div>

                    @if($debt->remainingPrincipalMinor() > 0 && $debt->status !== \App\Enums\DebtStatus::WrittenOff)
                        <form method="POST" action="{{ route('debts.payments.store', $debt) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2 pt-2 border-t border-[#E2E8F0]">
                            @csrf
                            <input name="principal_input" type="text" placeholder="Gốc" class="h-8 px-2 text-[12px] tabular-nums text-right border border-[#E2E8F0] rounded-[6px]">
                            <input name="interest_input" type="text" placeholder="Lãi (0)" class="h-8 px-2 text-[12px] tabular-nums text-right border border-[#E2E8F0] rounded-[6px]">
                            <select name="settlement_account_id" class="h-8 px-2 text-[12px] border border-[#E2E8F0] rounded-[6px]">
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                @endforeach
                            </select>
                            <x-ui.button type="submit" size="sm">{{ $debt->direction === \App\Enums\DebtDirection::Payable ? 'Trả Nợ' : 'Thu Hồi' }}</x-ui.button>
                        </form>
                    @endif
                </div>
            @empty
                <x-ui.empty-state icon="hand-coins" title="Chưa Có Khoản Công Nợ Nào" description="Ghi nhận các khoản vay hoặc cho vay để tách bạch gốc, lãi và phí chính xác." />
            @endforelse
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4 h-fit">
            <h2 class="text-[14px] font-semibold mb-3">Thêm Khoản Công Nợ</h2>
            <form method="POST" action="{{ route('debts.store') }}" class="space-y-3">
                @csrf
                <select name="direction" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                    <option value="payable">Tôi đi vay (Nợ phải trả)</option>
                    <option value="receivable">Tôi cho vay (Khoản phải thu)</option>
                </select>
                <input name="name" type="text" required placeholder="Tên khoản vay/cho vay" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                <input name="counterparty_name" type="text" required placeholder="Người cho vay / Người vay" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                <input name="principal_input" type="text" required placeholder="Số tiền gốc (VND)" class="w-full h-9 px-3 text-[13px] tabular-nums text-right border border-[#E2E8F0] rounded-[6px]">
                <select name="settlement_account_id" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                    <option value="">— Ghi nhận nợ cũ (không qua ví) —</option>
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}">Giải ngân qua: {{ $acc->name }}</option>
                    @endforeach
                </select>
                <input name="origin_date" type="date" value="{{ $defaultDate }}" required class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                <x-ui.button type="submit" class="w-full">Lưu Công Nợ</x-ui.button>
            </form>
        </div>
    </div>
</x-app-layout>
