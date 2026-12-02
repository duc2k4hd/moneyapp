<x-app-layout :title="$pageTitle" heading="Đồng Bộ Ngân Hàng (SePay Google Sheet)">
    <div class="space-y-6">
        <div class="bg-[#EFF6FF] border border-[#BFDBFE] rounded-[12px] p-4 text-xs text-[#1E40AF] space-y-1">
            <p class="font-semibold text-sm text-[#1E3A8A]">Cơ chế bảo vệ &amp; chống trùng lặp tuyệt đối:</p>
            <p>• <strong>Chỉ Quản trị viên toàn quyền</strong> mới được gắn Số tài khoản ngân hàng &amp; Link Google Sheet vào từng ví thành viên (ràng buộc duy nhất toàn hệ thống, thành viên khác không thể nhập trùng STK để xem trộm sao kê).</p>
            <p>• <strong>Chỉ thêm mới (Append-Only)</strong> theo <strong>Mã tham chiếu ngân hàng</strong> &amp; mốc thời gian mới nhất: khi bạn xóa bớt dòng cũ trên Google Sheet cho nhẹ, dữ liệu trong Money App vẫn giữ nguyên 100%.</p>
            <p>• <strong>Lịch Cron tự động</strong>: chạy 1 lần/ngày theo giờ cài đặt bên dưới; riêng <strong>ngày cuối tháng</strong> tự động chạy từ <strong>22:00</strong> trở đi.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Form gắn cấu hình đồng bộ mới --}}
            <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
                <h2 class="text-base font-semibold text-[#0F172A] mb-4">Gắn Google Sheet Cho Ví Ngân Hàng</h2>
                <form method="POST" action="{{ route('admin.bank-sync.store') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-[#475569] mb-1">Chọn Ví (kèm chủ tài khoản)</label>
                        @if ($accounts->isEmpty())
                            <div class="p-3 rounded-[8px] bg-[#FEF3C7] border border-[#FDE68A] text-xs text-[#92400E] space-y-2">
                                <p>Chưa có ví / tài khoản ngân hàng nào trong hệ thống. Hãy tạo ví MBBank trước khi gắn Google Sheet.</p>
                                <a href="{{ route('accounts.create') }}" class="inline-block px-3 py-1.5 font-medium bg-[#2563EB] text-white rounded-[6px] hover:bg-[#1D4ED8]">
                                    + Tạo Ví Ngân Hàng Ngay
                                </a>
                            </div>
                        @else
                            <select name="financial_account_id" required class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] bg-white">
                                @foreach ($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->user?->name }} — {{ $acc->name }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Ngân hàng</label>
                            <input type="text" name="bank_name" value="{{ old('bank_name', 'MBBank') }}" required placeholder="VD: MBBank"
                                   class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px]">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#475569] mb-1">Số tài khoản (độc quyền)</label>
                            <input type="text" name="bank_account_number" value="{{ old('bank_account_number') }}" required placeholder="VD: 0000000552004"
                                   class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] tabular-nums">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#475569] mb-1">Link Google Sheet (từ SePay)</label>
                        <input type="text" name="spreadsheet_url" value="{{ old('spreadsheet_url') }}" required placeholder="https://docs.google.com/spreadsheets/d/..."
                               class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px]">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-[#475569] mb-1">Giờ đồng bộ tự động hằng ngày (VN)</label>
                        <input type="time" name="daily_sync_time" value="{{ old('daily_sync_time', '23:00') }}" required
                               class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px]">
                    </div>
                    <label class="flex items-center gap-2 text-xs text-[#334155]">
                        <input type="checkbox" name="month_end_sync_enabled" value="1" checked class="rounded border-[#CBD5E1]">
                        Riêng ngày cuối tháng tự động đồng bộ từ 22:00
                    </label>
                    <button type="submit" class="w-full py-2.5 px-4 bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-medium rounded-[8px] cursor-pointer">
                        Lưu Cấu Hình Đồng Bộ
                    </button>
                </form>
            </div>

            {{-- Danh sách cấu hình đang quản lý --}}
            <div class="lg:col-span-2 bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs space-y-4">
                <h2 class="text-base font-semibold text-[#0F172A]">Danh Sách Kết Nối Đồng Bộ ({{ $syncs->count() }})</h2>
                @forelse ($syncs as $sync)
                    <div class="p-4 border border-[#E2E8F0] rounded-[10px] space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-sm font-semibold text-[#0F172A]">{{ $sync->bank_name }} · {{ $sync->bank_account_number }}</span>
                                    <span class="px-2 py-0.5 text-[11px] font-medium rounded-full {{ $sync->is_active ? 'bg-[#DCFCE7] text-[#15803D]' : 'bg-[#F1F5F9] text-[#64748B]' }}">
                                        {{ $sync->is_active ? 'Đang bật' : 'Tạm tắt' }}
                                    </span>
                                </div>
                                <p class="text-xs text-[#64748B] mt-0.5">
                                    Chủ ví: <strong>{{ $sync->user?->name }}</strong> · Ví: <strong>{{ $sync->financialAccount?->name }}</strong> · Đã đồng bộ: {{ $sync->logs_count }} GD
                                </p>
                                @if ($sync->last_synced_at)
                                    <p class="text-xs mt-1 {{ $sync->last_sync_status === 'error' ? 'text-[#DC2626]' : 'text-[#475569]' }}">
                                        Lần cuối: {{ $sync->last_synced_at->format('d/m/Y H:i') }} — {{ $sync->last_sync_message }}
                                    </p>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('admin.bank-sync.sync-now', $sync) }}">
                                @csrf
                                <button type="submit" class="px-3.5 py-2 text-xs font-medium bg-[#16A34A] hover:bg-[#15803D] text-white rounded-[8px] cursor-pointer">
                                    Đồng bộ ngay
                                </button>
                            </form>
                        </div>

                        <form method="POST" action="{{ route('admin.bank-sync.update-schedule', $sync) }}" class="flex flex-wrap items-center gap-3 pt-2.5 border-t border-[#F1F5F9]">
                            @csrf
                            <label class="flex items-center gap-1.5 text-xs text-[#475569]">
                                Giờ chạy/ngày:
                                <input type="time" name="daily_sync_time" value="{{ $sync->daily_sync_time }}" required class="px-2 py-1 text-xs border border-[#E2E8F0] rounded-[6px]">
                            </label>
                            <label class="flex items-center gap-1.5 text-xs text-[#475569]">
                                <input type="checkbox" name="month_end_sync_enabled" value="1" @checked($sync->month_end_sync_enabled)>
                                Cuối tháng 22h
                            </label>
                            <label class="flex items-center gap-1.5 text-xs text-[#475569]">
                                <input type="checkbox" name="is_active" value="1" @checked($sync->is_active)>
                                Bật tự động
                            </label>
                            <button type="submit" class="px-3 py-1 text-xs font-medium bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] hover:bg-[#F1F5F9] cursor-pointer">
                                Cập nhật lịch
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-[#64748B]">Chưa có ví nào được gắn đồng bộ Google Sheet.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
