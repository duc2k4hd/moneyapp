<x-app-layout :pageTitle="$pageTitle" :heading="$account->name">
    <div class="space-y-4">
        <div class="bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] p-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-[12px] text-[#64748B]">{{ $account->account_type->label() }} · Trạng thái: {{ $account->status->label() }}</p>
                <p class="text-[24px] font-bold mt-1">
                    <x-finance.amount-display :amountMinor="$account->currentBalanceMinor()" :currencyCode="$account->currency_code" :privacyMode="$privacyMode" />
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('accounts.edit', $account) }}">
                    <x-ui.button variant="secondary" size="sm">Chỉnh Sửa</x-ui.button>
                </a>
                @if($account->status === \App\Enums\FinancialAccountStatus::Active)
                    <form method="POST" action="{{ route('accounts.archive', $account) }}" class="inline">
                        @csrf
                        <input type="hidden" name="confirm_non_zero" value="1">
                        <x-ui.button type="submit" variant="danger" size="sm">Lưu Trữ / Đóng</x-ui.button>
                    </form>
                @else
                    <form method="POST" action="{{ route('accounts.restore', $account) }}" class="inline">
                        @csrf
                        <x-ui.button type="submit" size="sm">Khôi Phục</x-ui.button>
                    </form>
                @endif
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-[6px] overflow-hidden">
            <div class="px-4 py-3 border-b border-[#E2E8F0] bg-[#F8FAFC]">
                <h2 class="text-[14px] font-semibold">Lịch Sử Bút Toán Sổ Cái Của Tài Khoản</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-[13px] text-left">
                    <thead class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[#64748B]">
                        <tr>
                            <th class="px-3 py-2 font-medium">Ngày hiệu lực</th>
                            <th class="px-3 py-2 font-medium">Mã bút toán</th>
                            <th class="px-3 py-2 font-medium">Diễn giải</th>
                            <th class="px-3 py-2 font-medium text-right">Nợ (Debit)</th>
                            <th class="px-3 py-2 font-medium text-right">Có (Credit)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse($recentLines as $line)
                            <tr>
                                <td class="px-3 py-2 tabular-nums">{{ \App\Services\DateBoundaryHelper::formatDate($line->journalEntry->effective_date) }}</td>
                                <td class="px-3 py-2 font-mono text-[12px]">{{ $line->journalEntry->entry_number }}</td>
                                <td class="px-3 py-2">{{ $line->journalEntry->description }}</td>
                                <td class="px-3 py-2 text-right">
                                    @if($line->direction === \App\Enums\JournalDirection::Debit)
                                        <x-finance.amount-display :amountMinor="$line->amount_minor" :privacyMode="$privacyMode" />
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-right">
                                    @if($line->direction === \App\Enums\JournalDirection::Credit)
                                        <x-finance.amount-display :amountMinor="$line->amount_minor" :privacyMode="$privacyMode" />
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-[#64748B]">Chưa có bút toán nào phát sinh.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-t border-[#E2E8F0]">
                {{ $recentLines->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
