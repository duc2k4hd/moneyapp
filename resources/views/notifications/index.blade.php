<x-app-layout :title="$pageTitle">
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-[#0F172A]">Trung Tâm Thông Báo</h1>
                <p class="text-sm text-[#64748B]">Hiện có {{ $unreadCount }} thông báo chưa đọc.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('notifications.index', ['filter' => $filter === 'unread' ? 'all' : 'unread']) }}"
                   class="px-3 py-2 text-sm font-medium bg-white border border-[#E2E8F0] rounded-[8px] hover:bg-[#F8FAFC]">
                    {{ $filter === 'unread' ? 'Xem tất cả' : 'Chỉ xem chưa đọc' }}
                </a>
                <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                    @csrf
                    <button type="submit" class="px-3 py-2 text-sm font-medium bg-[#2563EB] hover:bg-[#1D4ED8] text-white rounded-[8px]">
                        Đánh dấu đã đọc tất cả
                    </button>
                </form>
                <form method="POST" action="{{ route('settings.notifications.test-email') }}">
                    @csrf
                    <button type="submit" class="px-3 py-2 text-sm font-medium bg-white border border-[#E2E8F0] rounded-[8px] hover:bg-[#F8FAFC]">
                        Gửi email thử
                    </button>
                </form>
            </div>
        </div>

        <div class="bg-white border border-[#E2E8F0] rounded-[12px] divide-y divide-[#F1F5F9] shadow-xs">
            @forelse ($notifications as $item)
                <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $item->read_at === null ? 'bg-[#EFF6FF]/40' : '' }}">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            @if ($item->read_at === null)
                                <span class="w-2 h-2 rounded-full bg-[#2563EB]"></span>
                            @endif
                            <h3 class="text-sm font-semibold text-[#0F172A]">{{ $item->title }}</h3>
                            <span class="text-xs text-[#94A3B8]">{{ $item->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                        <p class="text-sm text-[#475569]">{{ $item->body }}</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        @if ($item->action_url)
                            <a href="{{ $item->action_url }}" class="px-3 py-1.5 text-xs font-medium bg-white border border-[#E2E8F0] rounded-[6px] hover:bg-[#F8FAFC]">
                                Xem chi tiết
                            </a>
                        @endif
                        @if ($item->read_at === null)
                            <form method="POST" action="{{ route('notifications.mark-read', $item) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-[#2563EB] text-white rounded-[6px] hover:bg-[#1D4ED8]">
                                    Đã đọc
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-[#64748B]">
                    Chưa có thông báo nào.
                </div>
            @endforelse
        </div>

        <div>
            {{ $notifications->links() }}
        </div>
    </div>
</x-app-layout>
