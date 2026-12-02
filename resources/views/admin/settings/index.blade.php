<x-app-layout :title="$pageTitle" heading="Cài Đặt Hệ Thống (Admin)">
    <div class="space-y-6 max-w-4xl">
        <div>
            <h2 class="text-lg font-bold text-[#0F172A]">Thương Hiệu, Favicon &amp; Chính Sách Đội Nhóm</h2>
            <p class="text-sm text-[#64748B]">Thay đổi biểu tượng tab trình duyệt (Favicon), Logo, Tên ứng dụng, thông báo chung và quyền thao tác của thành viên.</p>
        </div>

        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 sm:p-6 shadow-xs space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Favicon --}}
                <div class="p-4 border border-[#E2E8F0] rounded-[10px] space-y-3 bg-[#F8FAFC]">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-semibold text-[#0F172A]">Favicon (Biểu tượng trình duyệt)</span>
                        <img src="{{ $sys['favicon_path'] }}?v={{ $sys['favicon_version'] }}" alt="Favicon hiện tại"
                             class="w-9 h-9 rounded-[8px] border border-[#E2E8F0] bg-white object-contain p-0.5">
                    </div>
                    <input type="file" name="favicon_file" accept=".png,.ico,.webp,.svg,.jpg,.jpeg"
                           class="w-full text-xs text-[#475569] file:mr-3 file:py-1.5 file:px-3 file:rounded-[6px] file:border file:border-[#E2E8F0] file:bg-white file:text-xs file:font-medium hover:file:bg-[#F1F5F9]">
                    <p class="text-[11px] text-[#64748B]">Hỗ trợ PNG, ICO, SVG, WEBP (tối đa 2MB, khuyên dùng ảnh vuông).</p>
                </div>

                {{-- Logo --}}
                <div class="p-4 border border-[#E2E8F0] rounded-[10px] space-y-3 bg-[#F8FAFC]">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-semibold text-[#0F172A]">Logo Thương Hiệu</span>
                        @if ($sys['logo_path'])
                            <img src="{{ $sys['logo_path'] }}?v={{ $sys['favicon_version'] }}" alt="Logo hiện tại"
                                 class="w-9 h-9 rounded-[8px] border border-[#E2E8F0] bg-white object-contain p-0.5">
                        @else
                            <span class="w-9 h-9 rounded-[8px] bg-[#2563EB] text-white font-bold text-sm flex items-center justify-center">M</span>
                        @endif
                    </div>
                    <input type="file" name="logo_file" accept=".png,.webp,.svg,.jpg,.jpeg"
                           class="w-full text-xs text-[#475569] file:mr-3 file:py-1.5 file:px-3 file:rounded-[6px] file:border file:border-[#E2E8F0] file:bg-white file:text-xs file:font-medium hover:file:bg-[#F1F5F9]">
                    <p class="text-[11px] text-[#64748B]">Hiển thị ở góc trên menu bên trái và màn hình đăng nhập (tối đa 4MB).</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-[#475569] mb-1">Tên website / thương hiệu</label>
                    <input type="text" name="brand_name" value="{{ old('brand_name', $sys['brand_name']) }}" required
                           class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-[#475569] mb-1">Mô tả ngắn (Tagline)</label>
                    <input type="text" name="tagline" value="{{ old('tagline', $sys['tagline']) }}" required
                           class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-[#475569] mb-1">Màu chủ đạo (Theme Color)</label>
                    <div class="flex items-center gap-2">
                        <input type="color" value="{{ old('primary_color', $sys['primary_color']) }}"
                               oninput="this.nextElementSibling.value = this.value.toUpperCase()"
                               class="w-10 h-9 p-0.5 border border-[#E2E8F0] rounded-[6px] bg-white cursor-pointer">
                        <input type="text" name="primary_color" value="{{ old('primary_color', $sys['primary_color']) }}" required pattern="^#[0-9A-Fa-f]{6}$"
                               class="flex-1 px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px] font-mono uppercase">
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-[#475569] mb-1">Thông báo toàn hệ thống (hiển thị cho tất cả thành viên nếu nhập)</label>
                <input type="text" name="system_notice" value="{{ old('system_notice', $sys['system_notice']) }}" placeholder="VD: Nhắc anh em chốt sổ chi tiêu trước 22h ngày cuối tháng..."
                       class="w-full px-3 py-2 text-sm border border-[#E2E8F0] rounded-[8px]">
            </div>

            <div class="pt-3 border-t border-[#E2E8F0] space-y-2.5">
                <h3 class="text-sm font-semibold text-[#0F172A]">Phân Quyền Thành Viên Đội Nhóm</h3>
                <label class="flex items-center gap-2.5 text-sm text-[#334155]">
                    <input type="checkbox" name="members_can_edit_transactions" value="1" @checked($sys['members_can_edit_transactions']) class="rounded border-[#CBD5E1]">
                    Cho phép thành viên tự sửa tiêu đề / danh mục / ghi chú giao dịch (kể cả giao dịch đồng bộ từ ngân hàng)
                </label>
                <label class="flex items-center gap-2.5 text-sm text-[#334155]">
                    <input type="checkbox" name="members_can_export_csv" value="1" @checked($sys['members_can_export_csv']) class="rounded border-[#CBD5E1]">
                    Cho phép thành viên xuất dữ liệu giao dịch ra file CSV
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="submit" class="px-5 py-2.5 bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-medium rounded-[8px] cursor-pointer">
                    Lưu Cài Đặt Hệ Thống
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
