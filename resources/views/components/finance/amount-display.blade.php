@props([
    'amountMinor' => 0,
    'currencyCode' => null,
    'type' => 'neutral', // neutral|income|expense|transfer|warning
    'showSign' => false,
    'privacyMode' => false,
])

@php
    $colorClass = match ($type) {
        'income' => 'text-[#16A34A]',
        'expense' => 'text-[#DC2626]',
        'transfer' => 'text-[#2563EB]',
        'warning' => 'text-[#D97706]',
        default => 'text-[#0F172A]',
    };
    $formatted = \App\Services\MoneyFormatter::format((int) $amountMinor, $currencyCode, (bool) $showSign, (bool) $privacyMode);
@endphp

<span {{ $attributes->merge(['class' => 'tabular-nums font-medium '.$colorClass]) }}>
    {{ $formatted }}
</span>
