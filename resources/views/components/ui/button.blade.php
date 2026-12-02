@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'disabled' => false,
])

@php
    $base = 'inline-flex items-center justify-center gap-1.5 font-medium rounded-[6px] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] focus-visible:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer';
    $variants = [
        'primary' => 'bg-[#2563EB] text-white hover:bg-[#1D4ED8] active:bg-[#1E40AF]',
        'dark' => 'bg-[#0F172A] text-white hover:bg-[#1E293B]',
        'secondary' => 'bg-[#F8FAFC] text-[#0F172A] border border-[#E2E8F0] hover:bg-[#F1F5F9]',
        'danger' => 'bg-[#DC2626] text-white hover:bg-[#B91C1C]',
        'ghost' => 'bg-transparent text-[#64748B] hover:bg-[#F1F5F9] hover:text-[#0F172A]',
    ];
    $sizes = [
        'sm' => 'h-8 px-2.5 text-[12px]',
        'md' => 'h-9 px-3.5 text-[13px] min-h-[36px] sm:min-h-[36px]',
        'lg' => 'h-11 px-4 text-[14px] min-h-[44px]',
    ];
@endphp

<button
    type="{{ $type }}"
    @disabled($disabled)
    {{ $attributes->merge(['class' => $base.' '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md'])]) }}
>
    {{ $slot }}
</button>
