@props([
    'name',
    'title' => '',
    'maxWidth' => 'max-w-lg',
])

<div
    x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
    x-on:close-modal.window="if ($event.detail === '{{ $name }}') open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0F172A]/40"
    role="dialog"
    aria-modal="true"
>
    <div
        x-on:click.outside="open = false"
        class="w-full {{ $maxWidth }} bg-white border border-[#E2E8F0] rounded-[8px] shadow-sm overflow-hidden"
    >
        @if($title)
            <div class="flex items-center justify-between px-4 py-3 border-b border-[#E2E8F0] bg-[#F8FAFC]">
                <h3 class="text-[14px] font-semibold text-[#0F172A]">{{ $title }}</h3>
                <button type="button" x-on:click="open = false" class="text-[#64748B] hover:text-[#0F172A] cursor-pointer" aria-label="Đóng">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        @endif
        <div class="p-4">
            {{ $slot }}
        </div>
    </div>
</div>
