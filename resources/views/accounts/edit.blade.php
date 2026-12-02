<x-app-layout :pageTitle="$pageTitle" :heading="'Chỉnh Sửa: '.$account->name">
    <div class="max-w-2xl bg-white border border-[#E2E8F0] rounded-[6px] p-4 sm:p-5">
        <form method="POST" action="{{ route('accounts.update', $account) }}" class="space-y-4">
            @csrf
            @method('PATCH')
            <input type="hidden" name="version" value="{{ $account->version }}">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Tên tài khoản *</label>
                    <input name="name" type="text" value="{{ old('name', $account->name) }}" required class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Tổ chức / Ngân hàng</label>
                    <input name="institution_name" type="text" value="{{ old('institution_name', $account->institution_name) }}" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">4 số cuối</label>
                    <input name="last_four" type="text" maxlength="4" value="{{ old('last_four', $account->last_four) }}" class="w-full h-9 px-3 text-[13px] tabular-nums border border-[#E2E8F0] rounded-[6px]">
                </div>
                <div>
                    <label class="block text-[12px] text-[#64748B] mb-1">Ngưỡng số dư thấp (VND)</label>
                    <input name="low_balance_threshold_input" type="text" value="{{ old('low_balance_threshold_input', $account->low_balance_threshold_minor !== null ? \App\Services\MoneyFormatter::format($account->low_balance_threshold_minor) : '') }}" class="w-full h-9 px-3 text-[13px] tabular-nums text-right border border-[#E2E8F0] rounded-[6px]">
                </div>
            </div>

            <div class="space-y-2 pt-2 border-t border-[#E2E8F0]">
                <label class="flex items-center gap-2 text-[13px] cursor-pointer">
                    <input type="checkbox" name="include_in_available_cash" value="1" @checked(old('include_in_available_cash', $account->include_in_available_cash))>
                    <span>Tính vào Tổng Tiền Khả Dụng</span>
                </label>
                <label class="flex items-center gap-2 text-[13px] cursor-pointer">
                    <input type="checkbox" name="include_in_net_worth" value="1" @checked(old('include_in_net_worth', $account->include_in_net_worth))>
                    <span>Tính vào Giá Trị Tài Sản Ròng</span>
                </label>
                <label class="flex items-center gap-2 text-[13px] cursor-pointer">
                    <input type="checkbox" name="allow_negative" value="1" @checked(old('allow_negative', $account->allow_negative))>
                    <span>Cho phép số dư âm</span>
                </label>
            </div>

            <div class="flex items-center gap-2">
                <x-ui.button type="submit">Cập Nhật</x-ui.button>
                <a href="{{ route('accounts.show', $account) }}">
                    <x-ui.button variant="secondary">Hủy</x-ui.button>
                </a>
            </div>
        </form>
    </div>
</x-app-layout>
