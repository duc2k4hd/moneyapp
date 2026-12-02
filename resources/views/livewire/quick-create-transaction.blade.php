<div class="max-w-md mx-auto bg-white border border-[#E2E8F0] rounded-[8px] p-4 space-y-4">
    {{-- Tabs loại giao dịch --}}
    <div class="grid grid-cols-3 gap-1 p-1 bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px]">
        <button type="button" wire:click="setMode('expense')"
            class="h-9 rounded-[4px] text-[13px] font-medium cursor-pointer {{ $mode === 'expense' ? 'bg-white text-[#DC2626] border border-[#E2E8F0]' : 'text-[#64748B]' }}">
            Khoản Chi
        </button>
        <button type="button" wire:click="setMode('income')"
            class="h-9 rounded-[4px] text-[13px] font-medium cursor-pointer {{ $mode === 'income' ? 'bg-white text-[#16A34A] border border-[#E2E8F0]' : 'text-[#64748B]' }}">
            Khoản Thu
        </button>
        <button type="button" wire:click="setMode('transfer')"
            class="h-9 rounded-[4px] text-[13px] font-medium cursor-pointer {{ $mode === 'transfer' ? 'bg-white text-[#2563EB] border border-[#E2E8F0]' : 'text-[#64748B]' }}">
            Chuyển Tiền
        </button>
    </div>

    @if($successMessage)
        <div class="px-3 py-2 text-[12px] rounded-[6px] bg-[#F0FDF4] border border-[#BBF7D0] text-[#15803D]">
            {{ $successMessage }}
        </div>
    @endif

    @if($errorMessage)
        <div class="px-3 py-2 text-[12px] rounded-[6px] bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626]">
            {{ $errorMessage }}
        </div>
    @endif

    {{-- Khung hiển thị & nhập số tiền --}}
    <div class="bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] p-3 text-center">
        <p class="text-[11px] uppercase tracking-wider text-[#64748B]">Số Tiền (Hỗ trợ phép tính + − × ÷)</p>
        <input
            type="text"
            wire:model="amountDisplay"
            placeholder="0 ₫"
            class="w-full mt-1 bg-transparent text-center text-[26px] font-bold tabular-nums focus:outline-none {{ $mode === 'expense' ? 'text-[#DC2626]' : ($mode === 'income' ? 'text-[#16A34A]' : 'text-[#2563EB]') }}"
        >

        {{-- Bàn phím số tối ưu cảm ứng mobile --}}
        <div class="grid grid-cols-3 gap-1.5 mt-3">
            @foreach(['1','2','3','4','5','6','7','8','9','000','0'] as $key)
                <button type="button" wire:click="appendKey('{{ $key }}')"
                    class="h-11 rounded-[6px] bg-white border border-[#E2E8F0] text-[16px] font-medium text-[#0F172A] active:bg-[#F1F5F9] cursor-pointer">
                    {{ $key }}
                </button>
            @endforeach
            <button type="button" wire:click="appendKey('backspace')" aria-label="Xóa lùi"
                class="h-11 rounded-[6px] bg-white border border-[#E2E8F0] text-[#64748B] flex items-center justify-center active:bg-[#F1F5F9] cursor-pointer">
                <i data-lucide="delete" class="w-5 h-5"></i>
            </button>
        </div>
    </div>

    {{-- Ngày giao dịch --}}
    <div class="flex items-center justify-between gap-3">
        <span class="text-[13px] text-[#64748B]">Ngày giao dịch</span>
        <input type="date" wire:model="effectiveDate" class="h-9 px-2.5 text-[13px] tabular-nums border border-[#E2E8F0] rounded-[6px]">
    </div>

    {{-- Chọn Ví tiền --}}
    @if($mode !== 'income')
        <div>
            <label class="block text-[12px] text-[#64748B] mb-1">{{ $mode === 'transfer' ? 'Từ ví nguồn' : 'Ví thanh toán' }}</label>
            <select wire:model="sourceAccountId" class="w-full h-10 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px] bg-white">
                @foreach($accounts as $acc)
                    <option value="{{ $acc->id }}">{{ $acc->name }} ({{ \App\Services\MoneyFormatter::format($acc->currentBalanceMinor()) }})</option>
                @endforeach
            </select>
        </div>
    @endif

    @if($mode !== 'expense')
        <div>
            <label class="block text-[12px] text-[#64748B] mb-1">{{ $mode === 'transfer' ? 'Đến ví đích' : 'Ví nhận tiền' }}</label>
            <select wire:model="destinationAccountId" class="w-full h-10 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px] bg-white">
                @foreach($accounts as $acc)
                    <option value="{{ $acc->id }}">{{ $acc->name }} ({{ \App\Services\MoneyFormatter::format($acc->currentBalanceMinor()) }})</option>
                @endforeach
            </select>
        </div>
    @endif

    {{-- Lưới danh mục --}}
    @if($mode !== 'transfer')
        <div>
            <label class="block text-[12px] text-[#64748B] mb-1.5">Danh mục</label>
            <div class="grid grid-cols-3 gap-2">
                @foreach($categories as $cat)
                    <button type="button" wire:click="$set('categoryId', {{ $cat->id }})"
                        class="min-h-[44px] px-2 py-2 rounded-[6px] border text-[12px] flex flex-col items-center justify-center gap-1 cursor-pointer {{ $categoryId === $cat->id ? 'border-[#2563EB] bg-[#2563EB]/5 text-[#2563EB] font-semibold' : 'border-[#E2E8F0] bg-white text-[#0F172A]' }}">
                        <span class="truncate max-w-full">{{ $cat->name }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Ghi chú --}}
    <input type="text" wire:model="notes" placeholder="Nhập ghi chú (không bắt buộc)"
        class="w-full h-10 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">

    {{-- Tùy chọn nâng cao --}}
    <div>
        <button type="button" wire:click="$toggle('showAdvanced')" class="text-[12px] font-medium text-[#64748B] hover:text-[#0F172A] cursor-pointer">
            {{ $showAdvanced ? '▾ Ẩn Tùy Chọn Nâng Cao' : '▸ Tùy Chọn Nâng Cao (Tiêu đề, Phí)' }}
        </button>
        @if($showAdvanced)
            <div class="mt-2 space-y-2 p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px]">
                <input type="text" wire:model="title" placeholder="Tiêu đề tùy chỉnh" class="w-full h-9 px-3 text-[13px] bg-white border border-[#E2E8F0] rounded-[6px]">
                <input type="text" wire:model="feeInput" placeholder="Phí giao dịch (VND, mặc định 0)" class="w-full h-9 px-3 text-[13px] tabular-nums bg-white border border-[#E2E8F0] rounded-[6px]">
            </div>
        @endif
    </div>

    {{-- Nút Lưu chống nhấn nhiều lần --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
        <button type="button" wire:click="save(false)" wire:loading.attr="disabled"
            class="h-11 px-4 rounded-[6px] bg-[#0F172A] text-white text-[14px] font-medium hover:bg-[#1E293B] disabled:opacity-50 cursor-pointer">
            <span wire:loading.remove wire:target="save">Lưu Giao Dịch</span>
            <span wire:loading wire:target="save">Đang lưu...</span>
        </button>
        <button type="button" wire:click="save(true)" wire:loading.attr="disabled"
            class="h-11 px-4 rounded-[6px] bg-[#F8FAFC] border border-[#E2E8F0] text-[#0F172A] text-[13px] font-medium hover:bg-[#F1F5F9] disabled:opacity-50 cursor-pointer">
            Lưu &amp; Thêm Tiếp
        </button>
    </div>
</div>
