<x-app-layout :pageTitle="$pageTitle" heading="Cài Đặt Hệ Thống">
    <div class="max-w-4xl space-y-4">
        {{-- Tabs điều hướng --}}
        <div class="flex flex-wrap gap-1 border-b border-[#E2E8F0] pb-2">
            @php
                $tabs = [
                    'account' => 'Tài Khoản & Bảo Mật',
                    'financial' => 'Tài Chính',
                    'notifications' => 'Thông Báo',
                    'appearance' => 'Giao Diện',
                    'data' => 'Dữ Liệu',
                ];
            @endphp
            @foreach($tabs as $key => $label)
                <a href="{{ route('settings.index', ['section' => $key]) }}"
                   class="px-3 py-1.5 rounded-[6px] text-[13px] font-medium {{ $section === $key ? 'bg-[#2563EB] text-white' : 'text-[#64748B] hover:bg-[#F8FAFC] hover:text-[#0F172A]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if($section === 'account')
            <div class="space-y-4">
                {{-- Hồ sơ --}}
                <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4">
                    <h2 class="text-[15px] font-semibold mb-3">Thông Tin Tài Khoản</h2>
                    <form method="POST" action="{{ route('settings.profile.update') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label class="block text-[12px] text-[#64748B] mb-1">Tên hiển thị</label>
                            <input name="name" type="text" value="{{ old('name', $user->name) }}" required
                                class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                        </div>
                        <div>
                            <label class="block text-[12px] text-[#64748B] mb-1">Email đăng nhập</label>
                            <input name="email" type="email" value="{{ old('email', $user->email) }}" required
                                class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                        </div>
                        <div class="sm:col-span-2">
                            <x-ui.button type="submit">Lưu Hồ Sơ</x-ui.button>
                        </div>
                    </form>
                </div>

                {{-- Đổi mật khẩu --}}
                <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4">
                    <h2 class="text-[15px] font-semibold mb-3">Đổi Mật Khẩu</h2>
                    <form method="POST" action="{{ route('settings.password.update') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label class="block text-[12px] text-[#64748B] mb-1">Mật khẩu hiện tại</label>
                            <input name="current_password" type="password" required class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                        </div>
                        <div>
                            <label class="block text-[12px] text-[#64748B] mb-1">Mật khẩu mới (>= 12 ký tự)</label>
                            <input name="password" type="password" required class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                        </div>
                        <div>
                            <label class="block text-[12px] text-[#64748B] mb-1">Xác nhận mật khẩu mới</label>
                            <input name="password_confirmation" type="password" required class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                        </div>
                        <div class="sm:col-span-3">
                            <x-ui.button type="submit" variant="secondary">Cập Nhật Mật Khẩu</x-ui.button>
                        </div>
                    </form>
                </div>

                {{-- 2FA TOTP --}}
                <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4 space-y-3">
                    <h2 class="text-[15px] font-semibold">Xác Thực Hai Lớp (2FA TOTP)</h2>
                    @if(session('recovery_codes'))
                        <div class="p-3 rounded-[6px] bg-[#FEFCE8] border border-[#FDE047] text-[12px]">
                            <p class="font-semibold text-[#854D0E] mb-1">Lưu lại các mã khôi phục dùng một lần này ở nơi an toàn:</p>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-1 font-mono text-[#0F172A]">
                                @foreach(session('recovery_codes') as $rc)
                                    <span>{{ $rc }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($user->hasTwoFactorEnabled())
                        <p class="text-[13px] text-[#16A34A] font-medium">2FA đang được kích hoạt.</p>
                        <form method="POST" action="{{ route('settings.2fa.disable') }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            @method('DELETE')
                            <input name="current_password" type="password" placeholder="Nhập mật khẩu để tắt 2FA" required class="h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                            <x-ui.button type="submit" variant="danger">Tắt 2FA</x-ui.button>
                        </form>
                    @elseif($pendingSecret)
                        <div class="p-3 bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] text-[13px] space-y-2">
                            <p>Khóa bí mật TOTP (nhập vào ứng dụng Authenticator): <code class="font-mono font-semibold text-[#0F172A]">{{ $pendingSecret }}</code></p>
                            <form method="POST" action="{{ route('settings.2fa.confirm') }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                <input name="code" type="text" inputmode="numeric" maxlength="6" placeholder="Mã 6 chữ số" required class="h-9 px-3 text-[13px] tabular-nums border border-[#E2E8F0] rounded-[6px]">
                                <x-ui.button type="submit">Kích Hoạt 2FA</x-ui.button>
                            </form>
                        </div>
                    @else
                        <form method="POST" action="{{ route('settings.2fa.start') }}">
                            @csrf
                            <x-ui.button type="submit">Thiết Lập 2FA</x-ui.button>
                        </form>
                    @endif
                </div>

                {{-- App PIN --}}
                <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4 space-y-3">
                    <h2 class="text-[15px] font-semibold">Khóa Ứng Dụng Bằng Mã PIN (6 Số)</h2>
                    <form method="POST" action="{{ route('settings.pin.update') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label class="block text-[12px] text-[#64748B] mb-1">Mã PIN mới (6 chữ số)</label>
                            <input name="pin" type="password" inputmode="numeric" maxlength="6" class="w-full h-9 px-3 text-[13px] tabular-nums border border-[#E2E8F0] rounded-[6px]">
                        </div>
                        <div>
                            <label class="block text-[12px] text-[#64748B] mb-1">Xác nhận mã PIN</label>
                            <input name="pin_confirmation" type="password" inputmode="numeric" maxlength="6" class="w-full h-9 px-3 text-[13px] tabular-nums border border-[#E2E8F0] rounded-[6px]">
                        </div>
                        <div class="sm:col-span-2 flex flex-wrap gap-2">
                            <x-ui.button type="submit" variant="secondary">Lưu Mã PIN</x-ui.button>
                        </div>
                    </form>
                    @if($user->hasPinEnabled())
                        <form method="POST" action="{{ route('settings.pin.update') }}" class="flex flex-wrap items-center gap-2 pt-2 border-t border-[#E2E8F0]">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="disable_pin" value="1">
                            <input name="current_password" type="password" placeholder="Mật khẩu để tắt PIN" required class="h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                            <x-ui.button type="submit" variant="danger" size="sm">Tắt Mã PIN</x-ui.button>
                        </form>
                    @endif
                </div>

                {{-- Phiên đăng nhập --}}
                <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4 space-y-3">
                    <h2 class="text-[15px] font-semibold">Phiên Đăng Nhập Đang Hoạt Động</h2>
                    <div class="divide-y divide-[#E2E8F0] text-[13px]">
                        @forelse($sessions as $sess)
                            <div class="py-2 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-medium text-[#0F172A] truncate">
                                        {{ $sess['ip_address'] ?: 'Không rõ IP' }}
                                        @if($sess['is_current'])
                                            <span class="ml-1 text-[11px] text-[#16A34A] font-semibold">(Thiết bị hiện tại)</span>
                                        @endif
                                    </p>
                                    <p class="text-[11px] text-[#64748B] truncate">{{ $sess['user_agent'] }} · Hoạt động {{ $sess['last_active'] }}</p>
                                </div>
                            </div>
                        @empty
                            <p class="text-[#64748B] py-2">Không có thông tin phiên trong CSDL.</p>
                        @endforelse
                    </div>
                    <form method="POST" action="{{ route('settings.sessions.revoke') }}" class="flex flex-wrap items-center gap-2 pt-2 border-t border-[#E2E8F0]">
                        @csrf
                        @method('DELETE')
                        <input name="current_password" type="password" placeholder="Nhập mật khẩu để đăng xuất thiết bị khác" required class="h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px] flex-1 min-w-[220px]">
                        <x-ui.button type="submit" variant="danger" size="sm">Đăng Xuất Thiết Bị Khác</x-ui.button>
                    </form>
                </div>
            </div>
        @elseif($section === 'financial')
            <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4">
                <h2 class="text-[15px] font-semibold mb-3">Cấu Hình Tài Chính</h2>
                <form method="POST" action="{{ route('settings.financial.update') }}" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[12px] text-[#64748B] mb-1">Ngày bắt đầu kỳ tháng (1–28)</label>
                            <input name="month_start_day" type="number" min="1" max="28" value="{{ old('month_start_day', $settings->month_start_day) }}" required class="w-full h-9 px-3 text-[13px] tabular-nums border border-[#E2E8F0] rounded-[6px]">
                        </div>
                        <div>
                            <label class="block text-[12px] text-[#64748B] mb-1">Ngưỡng cảnh báo số dư thấp (VND)</label>
                            <input name="low_balance_threshold_input" type="text" value="{{ old('low_balance_threshold_input', \App\Services\MoneyFormatter::format($settings->low_balance_threshold_minor)) }}" required class="w-full h-9 px-3 text-[13px] tabular-nums border border-[#E2E8F0] rounded-[6px]">
                        </div>
                    </div>
                    <label class="inline-flex items-center gap-2 text-[13px] text-[#0F172A] cursor-pointer">
                        <input type="checkbox" name="allow_negative_balance" value="1" @checked($settings->allow_negative_balance) class="rounded border-[#E2E8F0]">
                        <span>Cho phép số dư ví thanh toán âm mặc định</span>
                    </label>
                    <div>
                        <x-ui.button type="submit">Lưu Cài Đặt Tài Chính</x-ui.button>
                    </div>
                </form>
            </div>
        @elseif($section === 'notifications')
            <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4">
                <h2 class="text-[15px] font-semibold mb-3">Cài Đặt Thông Báo Email</h2>
                <form method="POST" action="{{ route('settings.notifications.update') }}" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <label class="flex items-center gap-2 text-[13px] cursor-pointer">
                        <input type="checkbox" name="daily_reminder_enabled" value="1" @checked($settings->daily_reminder_enabled) class="rounded border-[#E2E8F0]">
                        <span>Nhắc nhập chi tiêu cuối ngày nếu chưa xác nhận</span>
                    </label>
                    <div>
                        <label class="block text-[12px] text-[#64748B] mb-1">Giờ nhắc hàng ngày ({{ config('moneyapp.timezone') }})</label>
                        <input name="daily_reminder_time" type="time" value="{{ old('daily_reminder_time', $settings->daily_reminder_time) }}" required class="h-9 px-3 text-[13px] tabular-nums border border-[#E2E8F0] rounded-[6px]">
                    </div>
                    <label class="flex items-center gap-2 text-[13px] cursor-pointer">
                        <input type="checkbox" name="email_privacy_mode" value="1" @checked($settings->email_privacy_mode) class="rounded border-[#E2E8F0]">
                        <span>Chế độ email riêng tư (ẩn số dư &amp; số tiền chi tiết trong nội dung email)</span>
                    </label>
                    <x-ui.button type="submit">Lưu Cài Đặt Thông Báo</x-ui.button>
                </form>
            </div>
        @elseif($section === 'appearance')
            <div class="bg-white border border-[#E2E8F0] rounded-[6px] p-4">
                <h2 class="text-[15px] font-semibold mb-3">Cài Đặt Giao Diện</h2>
                <form method="POST" action="{{ route('settings.appearance.update') }}" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[12px] text-[#64748B] mb-1">Mật độ hiển thị</label>
                            <select name="ui_density" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                                <option value="comfortable" @selected($settings->ui_density === 'comfortable')>Thoải mái (Comfortable)</option>
                                <option value="compact" @selected($settings->ui_density === 'compact')>Gọn nhẹ (Compact)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[12px] text-[#64748B] mb-1">Trang mặc định sau đăng nhập</label>
                            <select name="default_landing_page" class="w-full h-9 px-3 text-[13px] border border-[#E2E8F0] rounded-[6px]">
                                <option value="dashboard" @selected($settings->default_landing_page === 'dashboard')>Tổng Quan</option>
                                <option value="daily" @selected($settings->default_landing_page === 'daily')>Hôm Nay</option>
                                <option value="transactions" @selected($settings->default_landing_page === 'transactions')>Giao Dịch</option>
                            </select>
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-[13px] cursor-pointer">
                        <input type="checkbox" name="privacy_mode" value="1" @checked($settings->privacy_mode) class="rounded border-[#E2E8F0]">
                        <span>Bật Privacy Mode (ẩn toàn bộ số tiền trên màn hình)</span>
                    </label>
                    <label class="flex items-center gap-2 text-[13px] cursor-pointer">
                        <input type="checkbox" name="sidebar_collapsed" value="1" @checked($settings->sidebar_collapsed) class="rounded border-[#E2E8F0]">
                        <span>Thu gọn thanh điều hướng bên trái mặc định</span>
                    </label>
                    <x-ui.button type="submit">Lưu Giao Diện</x-ui.button>
                </form>
            </div>
        @else
            <x-ui.empty-state
                icon="database"
                title="Quản Lý Dữ Liệu & Sao Lưu"
                description="Các công cụ Đối soát Ledger, Import/Export và Backup mã hóa sẽ được kích hoạt tại Phase 2 và Phase 11–13."
            />
        @endif
    </div>
</x-app-layout>
