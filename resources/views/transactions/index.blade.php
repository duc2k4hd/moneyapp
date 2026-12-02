<x-app-layout :pageTitle="$pageTitle" heading="Quản Lý Giao Dịch">
    <div x-data="{ selectedTx: null }" class="space-y-4">
        {{-- Bộ lọc & Hành động --}}
        <form method="GET" action="{{ route('transactions.index') }}" class="bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] p-3 flex flex-wrap items-end gap-2">
            <div class="flex-1 min-w-[160px]">
                <label class="block text-[11px] text-[#64748B] mb-1">Tìm kiếm</label>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Tiêu đề giao dịch..." class="w-full h-9 px-2.5 text-[13px] bg-white border border-[#E2E8F0] rounded-[6px]">
            </div>
            <div>
                <label class="block text-[11px] text-[#64748B] mb-1">Loại</label>
                <select name="type" class="h-9 px-2.5 text-[13px] bg-white border border-[#E2E8F0] rounded-[6px]">
                    <option value="">Tất cả</option>
                    @foreach($types as $t)
                        <option value="{{ $t->value }}" @selected(request('type') === $t->value)>{{ $t->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] text-[#64748B] mb-1">Ví tiền</label>
                <select name="account_id" class="h-9 px-2.5 text-[13px] bg-white border border-[#E2E8F0] rounded-[6px]">
                    <option value="">Tất cả ví</option>
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}" @selected(request('account_id') == $acc->id)>{{ $acc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] text-[#64748B] mb-1">Từ ngày</label>
                <input type="date" name="from_date" value="{{ request('from_date') }}" class="h-9 px-2.5 text-[13px] bg-white border border-[#E2E8F0] rounded-[6px]">
            </div>
            <div>
                <label class="block text-[11px] text-[#64748B] mb-1">Đến ngày</label>
                <input type="date" name="to_date" value="{{ request('to_date') }}" class="h-9 px-2.5 text-[13px] bg-white border border-[#E2E8F0] rounded-[6px]">
            </div>
            <x-ui.button type="submit" variant="secondary" size="md">Lọc</x-ui.button>
            <a href="{{ route('transactions.quick-add') }}">
                <x-ui.button size="md">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Nhập Nhanh</span>
                </x-ui.button>
            </a>
        </form>

        {{-- Bảng danh sách giao dịch --}}
        <div class="bg-white border border-[#E2E8F0] rounded-[6px] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-[13px] text-left">
                    <thead class="bg-[#F8FAFC] border-b border-[#E2E8F0] text-[#64748B]">
                        <tr>
                            <th class="px-3 py-2 font-medium">Ngày</th>
                            <th class="px-3 py-2 font-medium">Giao dịch</th>
                            <th class="px-3 py-2 font-medium hidden sm:table-cell">Danh mục</th>
                            <th class="px-3 py-2 font-medium hidden md:table-cell">Ví tiền</th>
                            <th class="px-3 py-2 font-medium text-right">Số tiền</th>
                            <th class="px-3 py-2 font-medium text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody x-data="{ editingId: null }" class="divide-y divide-[#E2E8F0]">
                        @forelse($transactions as $tx)
                            @php
                                $displayType = match($tx->type) {
                                    \App\Enums\TransactionType::Income, \App\Enums\TransactionType::Refund => 'income',
                                    \App\Enums\TransactionType::Expense, \App\Enums\TransactionType::CreditPurchase => 'expense',
                                    default => 'transfer',
                                };
                            @endphp
                            <tr class="hover:bg-[#F8FAFC] {{ $tx->status === \App\Enums\TransactionStatus::Voided ? 'opacity-50 line-through' : '' }}">
                                <td class="px-3 py-2.5 tabular-nums whitespace-nowrap">
                                    {{ \App\Services\DateBoundaryHelper::formatDate($tx->effective_date) }}
                                </td>
                                <td class="px-3 py-2.5">
                                    <p class="font-medium text-[#0F172A]">{{ $tx->title }}</p>
                                    <p class="text-[11px] text-[#64748B]">{{ $tx->type->label() }} · {{ $tx->status->label() }}</p>
                                </td>
                                <td class="px-3 py-2.5 hidden sm:table-cell text-[#64748B]">
                                    @if($tx->splits->isNotEmpty())
                                        Chia {{ $tx->splits->count() }} danh mục
                                    @else
                                        {{ $tx->category?->name ?? '—' }}
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 hidden md:table-cell text-[#64748B]">
                                    {{ $tx->sourceAccount?->name ?? '' }}
                                    @if($tx->sourceAccount && $tx->destinationAccount) → @endif
                                    {{ $tx->destinationAccount?->name ?? '' }}
                                </td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                    <x-finance.amount-display
                                        :amountMinor="$tx->amount_minor"
                                        :type="$displayType"
                                        :showSign="true"
                                        :privacyMode="$privacyMode"
                                    />
                                </td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap space-x-2">
                                    @if($tx->status === \App\Enums\TransactionStatus::Posted)
                                        <button type="button" x-on:click="editingId = editingId === {{ $tx->id }} ? null : {{ $tx->id }}" class="text-[12px] text-[#2563EB] hover:underline cursor-pointer">Sửa</button>
                                        <form method="POST" action="{{ route('transactions.void', $tx) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-[12px] text-[#DC2626] hover:underline cursor-pointer">Hủy</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                            @if($tx->status === \App\Enums\TransactionStatus::Posted)
                                <tr x-show="editingId === {{ $tx->id }}" x-cloak class="bg-[#F8FAFC]">
                                    <td colspan="6" class="px-3 py-3">
                                        <form method="POST" action="{{ route('transactions.update', $tx) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2 items-center">
                                            @csrf
                                            @method('PATCH')
                                            <input type="text" name="title" value="{{ $tx->title }}" required placeholder="Tiêu đề giao dịch"
                                                   class="px-2.5 py-1.5 text-xs bg-white border border-[#E2E8F0] rounded-[6px]">
                                            <select name="category_id" class="px-2.5 py-1.5 text-xs bg-white border border-[#E2E8F0] rounded-[6px]">
                                                <option value="">-- Danh mục --</option>
                                                @foreach ($categories as $cat)
                                                    <option value="{{ $cat->id }}" @selected($tx->category_id === $cat->id)>{{ $cat->name }}</option>
                                                @endforeach
                                            </select>
                                            <input type="text" name="notes" value="{{ $tx->notes }}" placeholder="Ghi chú"
                                                   class="px-2.5 py-1.5 text-xs bg-white border border-[#E2E8F0] rounded-[6px]">
                                            <div class="flex items-center justify-end gap-2">
                                                <button type="button" x-on:click="editingId = null" class="px-2.5 py-1.5 text-xs text-[#64748B] hover:text-[#0F172A] cursor-pointer">Đóng</button>
                                                <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-[#2563EB] text-white rounded-[6px] hover:bg-[#1D4ED8] cursor-pointer">Lưu</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-[#64748B]">
                                    Chưa có giao dịch nào. Hãy nhấn "Nhập Nhanh" để ghi nhận giao dịch đầu tiên.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            {{ $transactions->links() }}
        </div>
    </div>
</x-app-layout>
