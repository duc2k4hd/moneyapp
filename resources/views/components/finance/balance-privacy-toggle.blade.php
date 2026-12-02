@props([
    'privacyMode' => false,
])

<button
    type="button"
    onclick="window.MoneyApp.togglePrivacy('{{ route('dashboard.privacy-toggle') }}', '{{ csrf_token() }}')"
    aria-label="{{ $privacyMode ? 'Hiện số tiền' : 'Ẩn số tiền' }}"
    title="{{ $privacyMode ? 'Hiện số tiền' : 'Ẩn số tiền (Privacy Mode)' }}"
    class="inline-flex items-center justify-center w-9 h-9 rounded-[6px] border border-[#E2E8F0] bg-white text-[#64748B] hover:text-[#0F172A] hover:bg-[#F8FAFC] cursor-pointer"
>
    <i data-lucide="{{ $privacyMode ? 'eye-off' : 'eye' }}" class="w-4 h-4"></i>
</button>
