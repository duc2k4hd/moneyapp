<x-app-layout :title="$pageTitle">
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-[#0F172A]">Nhật Ký Kiểm Toán &amp; Bảo Mật (Audit Logs)</h1>
                <p class="text-sm text-[#64748B]">Lưu vết chỉ đọc mọi thao tác bảo mật và biến động dữ liệu tài chính quan trọng.</p>
            </div>
            <form method="GET" action="{{ route('audit-logs.index') }}" class="flex flex-wrap items-center gap-2">
                @if (auth()->user()?->is_admin && $members->isNotEmpty())
                    <select name="user_id" class="px-3 py-2 text-sm bg-white border border-[#E2E8F0] rounded-[8px]">
                        <option value="">Tất cả thành viên</option>
                        @foreach ($members as $m)
                            <option value="{{ $m->id }}" @selected((string) $selectedMemberId === (string) $m->id)>{{ $m->name }}</option>
                        @endforeach
                    </select>
                @endif
                <input type="text" name="action" value="{{ $actionFilter }}" placeholder="Lọc theo hành động..."
                       class="px-3 py-2 text-sm bg-white border border-[#E2E8F0] rounded-[8px]">
                <button type="submit" class="px-4 py-2 text-sm font-medium bg-[#2563EB] hover:bg-[#1D4ED8] text-white rounded-[8px]">
                    Lọc
                </button>
            </form>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-[12px] p-5 shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-[#64748B] border-b border-[#E2E8F0]">
                        <tr>
                            <th class="py-2.5 pr-4">Thời gian</th>
                            <th class="py-2.5 px-4">Hành động</th>
                            <th class="py-2.5 px-4">Đối tượng</th>
                            <th class="py-2.5 pl-4">Địa chỉ IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1F5F9]">
                        @forelse ($logs as $log)
                            <tr>
                                <td class="py-3 pr-4 whitespace-nowrap text-[#475569] tabular-nums">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                                <td class="py-3 px-4 font-medium text-[#0F172A]">
                                    <span class="px-2 py-0.5 text-xs rounded-full bg-[#F1F5F9] text-[#334155]">{{ $log->action }}</span>
                                </td>
                                <td class="py-3 px-4 text-xs text-[#475569]">
                                    {{ $log->auditable_type ? class_basename($log->auditable_type).' #'.$log->auditable_id : '—' }}
                                </td>
                                <td class="py-3 pl-4 text-xs text-[#64748B] tabular-nums">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-[#64748B]">Chưa có bản ghi nhật ký nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            {{ $logs->links() }}
        </div>
    </div>
</x-app-layout>
