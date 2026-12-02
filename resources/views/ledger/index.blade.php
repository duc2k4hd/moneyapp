<x-app-layout :pageTitle="$pageTitle" heading="Sổ Cái Kép (Chỉ Đọc)">
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-[6px] border {{ $integrityReport['is_balanced'] ? 'bg-[#F0FDF4] border-[#BBF7D0]' : 'bg-[#FEF2F2] border-[#FECACA]' }}">
            <div>
                <p class="text-[14px] font-semibold {{ $integrityReport['is_balanced'] ? 'text-[#15803D]' : 'text-[#DC2626]' }}">
                    {{ $integrityReport['is_balanced'] ? 'Sổ cái cân bằng tuyệt đối (Tổng Debit = Tổng Credit & Projection khớp 100%)' : 'Cảnh báo: Phát hiện sai lệch trong Sổ cái!' }}
                </p>
                <p class="text-[12px] text-[#64748B]">Bút toán ghi sổ là bất biến (append-only). Mọi sửa/hủy thực hiện qua bút toán đảo.</p>
            </div>
            <form method="POST" action="{{ route('ledger.rebuild') }}">
                @csrf
                <x-ui.button type="submit" variant="secondary" size="sm">Dựng Lại Projection</x-ui.button>
            </form>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-[6px] overflow-x-auto">
            <table class="w-full text-[13px] text-left">
                <thead class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[#64748B]">
                    <tr>
                        <th class="px-3 py-2 font-medium">Ngày hiệu lực</th>
                        <th class="px-3 py-2 font-medium">Mã bút toán</th>
                        <th class="px-3 py-2 font-medium">Loại</th>
                        <th class="px-3 py-2 font-medium">Chi tiết Nợ / Có</th>
                        <th class="px-3 py-2 font-medium text-right">Tổng tiền</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @forelse($entries as $entry)
                        <tr>
                            <td class="px-3 py-2.5 tabular-nums align-top">{{ \App\Services\DateBoundaryHelper::formatDate($entry->effective_date) }}</td>
                            <td class="px-3 py-2.5 font-mono text-[12px] align-top">
                                {{ $entry->entry_number }}
                                @if($entry->reversalRecord)
                                    <span class="block text-[11px] text-[#D97706]">Đã đảo</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 align-top">{{ $entry->entry_type->value }}</td>
                            <td class="px-3 py-2.5">
                                <p class="font-medium text-[#0F172A] mb-1">{{ $entry->description }}</p>
                                <div class="space-y-0.5 text-[12px]">
                                    @foreach($entry->lines as $line)
                                        <div class="flex items-center justify-between gap-4">
                                            <span class="{{ $line->direction === \App\Enums\JournalDirection::Debit ? 'text-[#0F172A]' : 'pl-4 text-[#64748B]' }}">
                                                {{ $line->direction === \App\Enums\JournalDirection::Debit ? 'Nợ' : 'Có' }}: {{ $line->ledgerAccount?->name }}
                                            </span>
                                            <x-finance.amount-display :amountMinor="$line->amount_minor" :privacyMode="$privacyMode" />
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-3 py-2.5 text-right align-top font-semibold">
                                <x-finance.amount-display :amountMinor="$entry->total_debit_minor" :privacyMode="$privacyMode" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-[#64748B]">Sổ cái chưa có bút toán nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>
            {{ $entries->links() }}
        </div>
    </div>
</x-app-layout>
