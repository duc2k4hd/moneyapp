<x-app-layout :title="$pageTitle" heading="Quản Lý Đội Nhóm">
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-[#0F172A]">Thành Viên &amp; Phân Quyền Đội Nhóm</h2>
                <p class="text-sm text-[#64748B]">Mỗi thành viên có sổ tài chính riêng biệt. Quản trị viên toàn quyền tạo, khóa/mở khóa và giám sát toàn bộ thành viên.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Form tạo thành viên mới --}}
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <h3 class="text-base font-semibold text-[#0F172A] mb-4">Thêm Thành Viên Mới</h3>
                <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-[#475569] mb-1">Họ và tên</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="VD: Nguyễn Văn A"
                               class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px]">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#475569] mb-1">Email đăng nhập</label>
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="member@moneyapp.id.vn"
                               class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px]">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#475569] mb-1">Mật khẩu ban đầu (tối thiểu 8 ký tự, hoa/thường/số)</label>
                        <input type="password" name="password" required minlength="8"
                               class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px]">
                    </div>
                    <button type="submit" class="w-full py-2.5 px-4 bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-medium rounded-[8px] cursor-pointer">
                        Tạo Tài Khoản Thành Viên
                    </button>
                </form>
            </div>

            {{-- Danh sách thành viên --}}
            <div class="lg:col-span-2 bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <h3 class="text-base font-semibold text-[#0F172A] mb-4">Danh Sách Thành Viên ({{ $users->count() }})</h3>
                <div class="space-y-3">
                    @foreach ($users as $member)
                        @php
                            $stat = $accountStats->get($member->id);
                            $accCount = (int) ($stat->accounts_count ?? 0);
                            $cash = (int) ($stat->available_cash ?? 0);
                            $txCount = (int) ($txCounts[$member->id] ?? 0);
                        @endphp
                        <div class="p-4 border border-[#E2E8F0] rounded-[10px] flex flex-col gap-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-sm font-semibold text-[#0F172A]">{{ $member->name }}</span>
                                        <span class="px-2 py-0.5 text-[11px] font-medium rounded-full {{ $member->is_admin ? 'bg-[#DBEAFE] text-[#1D4ED8]' : 'bg-[#F1F5F9] text-[#475569]' }}">
                                            {{ $member->is_admin ? 'Quản trị toàn quyền' : 'Thành viên' }}
                                        </span>
                                        <span class="px-2 py-0.5 text-[11px] font-medium rounded-full {{ $member->is_active ? 'bg-[#DCFCE7] text-[#15803D]' : 'bg-[#FEE2E2] text-[#B91C1C]' }}">
                                            {{ $member->is_active ? 'Đang hoạt động' : 'Đã tạm khóa' }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-[#64748B] mt-0.5">
                                        {{ $member->email }} · {{ $accCount }} ví · {{ $txCount }} giao dịch
                                    </p>
                                </div>
                                <div class="text-left sm:text-right">
                                    <div class="text-xs text-[#64748B]">Tiền khả dụng</div>
                                    <div class="text-sm font-bold text-[#0F172A] tabular-nums privacy-sensitive">
                                        {{ \App\Services\MoneyFormatter::format($cash) }}
                                    </div>
                                </div>
                            </div>

                            @if (! $member->is_admin)
                                <div class="flex flex-wrap items-center justify-between gap-2 pt-2.5 border-t border-[#F1F5F9]">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <form method="POST" action="{{ route('admin.users.impersonate', $member) }}">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-[#2563EB] hover:bg-[#1D4ED8] text-white rounded-[6px] cursor-pointer">
                                                Quản lý dữ liệu
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('admin.users.toggle-status', $member) }}">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 text-xs font-medium rounded-[6px] border cursor-pointer {{ $member->is_active ? 'border-[#FECACA] text-[#DC2626] hover:bg-[#FEF2F2]' : 'border-[#BBF7D0] text-[#15803D] hover:bg-[#F0FDF4]' }}">
                                                {{ $member->is_active ? 'Tạm khóa' : 'Mở khóa' }}
                                            </button>
                                        </form>
                                    </div>

                                    <form method="POST" action="{{ route('admin.users.reset-password', $member) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        <input type="password" name="new_password" required minlength="8" placeholder="Mật khẩu mới"
                                               class="w-36 px-2.5 py-1 text-xs border border-[#E2E8F0] rounded-[6px]">
                                        <button type="submit" class="px-2.5 py-1 text-xs font-medium bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] hover:bg-[#F1F5F9] cursor-pointer">
                                            Đổi MK
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
