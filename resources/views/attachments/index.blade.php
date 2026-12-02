<x-app-layout :title="$pageTitle">
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-bold text-[#0F172A]">Kho Chứng Từ &amp; Hóa Đơn Bảo Vệ</h1>
            <p class="text-sm text-[#64748B]">Mọi ảnh hóa đơn được lưu tại <code>storage/app/public/protected/</code> (không public symlink) và chỉ phục vụ qua phiên đăng nhập hợp lệ.</p>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
            <h2 class="text-base font-semibold text-[#0F172A] mb-3">Tải Lên Chứng Từ Mới</h2>
            <form method="POST" action="{{ route('attachments.store') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
                @csrf
                <input type="file" name="file" accept="image/jpeg,image/png,image/webp,application/pdf" required class="text-sm text-[#475569]">
                <button type="submit" class="px-4 py-2 bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-medium rounded-[8px]">
                    Tải lên bảo mật
                </button>
            </form>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse ($attachments as $att)
                <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-4 shadow-xs flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-sm font-medium text-[#0F172A] truncate">{{ $att->original_name }}</div>
                        <div class="text-xs text-[#64748B]">{{ number_format($att->size_bytes / 1024, 1) }} KB · {{ $att->created_at->format('d/m/Y H:i') }}</div>
                    </div>
                    <a href="{{ route('attachments.show', $att) }}" target="_blank" rel="noopener"
                       class="px-3 py-1.5 text-xs font-medium bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px] hover:bg-[#F1F5F9] shrink-0">
                        Xem tệp
                    </a>
                </div>
            @empty
                <div class="col-span-full bg-white border border-[#E2E8F0] rounded-[12px] p-8 text-center text-sm text-[#64748B]">
                    Chưa có chứng từ nào được tải lên.
                </div>
            @endforelse
        </div>

        <div>
            {{ $attachments->links() }}
        </div>
    </div>
</x-app-layout>
