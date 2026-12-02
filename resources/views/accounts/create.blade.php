<x-app-layout :pageTitle="$pageTitle" heading="Thêm Ví Tiền / Tài Khoản">
    <div class="max-w-2xl bg-white border border-[#E2E8F0] rounded-[6px] p-4 sm:p-5">
        <form method="POST" action="{{ route('accounts.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Tên tài khoản *</label>
                    <input name="name" type="text" value="{{ old('name') }}" required placeholder="VD: Vietcombank, Ví tiền mặt"
                        class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Loại tài khoản *</label>
                    <select name="account_type" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                        @foreach($accountTypes as $type)
                            <option value="{{ $type->value }}" @selected(old('account_type') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Ngân hàng / Tổ chức</label>
                    <input name="institution_name" type="text" value="{{ old('institution_name') }}" placeholder="VD: Vietcombank, MoMo"
                        class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">4 số cuối (nếu có)</label>
                    <input name="last_four" type="text" maxlength="4" value="{{ old('last_four') }}" placeholder="1234"
                        class="w-full h-9 px-3 text-[13px] tabular-nums border border-[#E2E8F0] rounded-[6px]">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Số dư ban đầu (VND)</label>
                    <input name="opening_balance_input" type="text" value="{{ old('opening_balance_input', '0') }}"
                        class="w-full h-9 px-3 text-[13px] tabular-nums text-right border border-[#E2E8F0] rounded-[6px]">
                    <p class="text-[11px] text-[#64748B] mt-0.5">Hạch toán vào Vốn ban đầu, không tính là thu nhập.</p>
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Ngày bắt đầu theo dõi *</label>
                    <input name="opening_date" type="date" value="{{ old('opening_date', $defaultDate) }}" required
                        class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                </div>
            </div>

            <div class="space-y-2 pt-2 border-t border-[#E2E8F0]">
                <label class="flex items-center gap-2 text-[13px] cursor-pointer">
                    <input type="checkbox" name="include_in_available_cash" value="1" @checked(old('include_in_available_cash', true))>
                    <span>Tính vào Tổng Tiền Khả Dụng</span>
                </label>
                <label class="flex items-center gap-2 text-[13px] cursor-pointer">
                    <input type="checkbox" name="include_in_net_worth" value="1" @checked(old('include_in_net_worth', true))>
                    <span>Tính vào Giá Trị Tài Sản Ròng (Net Worth)</span>
                </label>
                <label class="flex items-center gap-2 text-[13px] cursor-pointer">
                    <input type="checkbox" name="allow_negative" value="1" @checked(old('allow_negative', false))>
                    <span>Cho phép số dư âm</span>
                </label>
            </div>

            <div class="flex items-center gap-2 pt-2">
                <x-ui.button type="submit">Lưu Tài Khoản</x-ui.button>
                <a href="{{ route('accounts.index') }}">
                    <x-ui.button variant="secondary">Hủy</x-ui.button>
                </a>
            </div>
        </form>
    </div>
</x-app-layout>
