@props([
    'icon' => 'inbox',
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center py-10 px-4 bg-[#F8FAFC] border border-[#E2E8F0] rounded-[6px]']) }}>
    <div class="w-10 h-10 rounded-[6px] bg-white border border-[#E2E8F0] flex items-center justify-center text-[#64748B] mb-3">
        <i data-lucide="{{ $icon }}" class="w-5 h-5"></i>
    </div>
    <h3 class="text-[14px] font-semibold text-[#0F172A]">{{ $title }}</h3>
    @if($description)
        <p class="mt-1 text-[13px] text-[#64748B] max-w-md">{{ $description }}</p>
    @endif
    @if(isset($action))
        <div class="mt-4">{{ $action }}</div>
    @endif
</div>
