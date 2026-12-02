<x-app-layout :pageTitle="$pageTitle" heading="Quản Lý Trả Góp">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-3">
            @forelse($installments as $ins)
                <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4 space-y-2">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-[14px] font-semibold text-[#0F172A]">{{ $ins->name }}</h3>
                            <p class="text-[12px] text-[#64748B]">{{ $ins->term_months }} kỳ · {{ $ins->interest_method->label() }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[13px] font-bold">
                                <x-finance.amount-display :amountMinor="$ins->financed_amount_minor" :privacyMode="$privacyMode" />
                            </p>
                            <p class="text-[11px] text-[#64748B]">Tổng giá: <x-finance.amount-display :amountMinor="$ins->total_price_minor" :privacyMode="$privacyMode" /></p>
                        </div>
                    </div>
                </div>
            @empty
                <x-ui.empty-state icon="calendar-clock" title="Chưa Có Khoản Trả Góp" description="Theo dõi lịch trả góp từng kỳ với độ chính xác tuyệt đối đến từng đồng." />
            @endforelse
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4 h-fit">
            <h2 class="text-[14px] font-semibold mb-3">Tạo Kế Hoạch Trả Góp</h2>
            <form method="POST" action="{{ route('installments.store') }}" class="space-y-3">
                @csrf
                <input name="name" type="text" required placeholder="Tên sản phẩm / khoản trả góp" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                <input name="total_price_input" type="text" required placeholder="Giá trị ban đầu (VND)" class="w-full h-9 px-3 text-[13px] tabular-nums text-right border border-[#E2E8F0] rounded-[6px]">
                <input name="down_payment_input" type="text" placeholder="Trả trước (mặc định 0)" class="w-full h-9 px-3 text-[13px] tabular-nums text-right border border-[#E2E8F0] rounded-[6px]">
                <div class="grid grid-cols-2 gap-2">
                    <input name="term_months" type="number" min="1" max="360" value="12" required class="h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                    <select name="interest_method" class="h-9 px-2 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                        @foreach($methods as $m)
                            <option value="{{ $m->value }}">{{ $m->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <input name="start_date" type="date" value="{{ $defaultDate }}" required class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                <x-ui.button type="submit" class="w-full">Tạo Lịch Trả Góp</x-ui.button>
            </form>
        </div>
    </div>
</x-app-layout>
