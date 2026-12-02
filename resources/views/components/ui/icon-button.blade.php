@props([
    'label',
    'type' => 'button',
])

<button
    type="{{ $type }}"
    aria-label="{{ $label }}"
    title="{{ $label }}"
    {{ $attributes->merge(['class' => 'inline-flex items-center justify-center w-9 h-9 min-w-[36px] min-h-[36px] rounded-[6px] text-[#64748B] hover:text-[#0F172A] hover:bg-[#F1F5F9] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2563EB] cursor-pointer']) }}
>
    {{ $slot }}
</button>
