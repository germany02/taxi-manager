@props(['status'])

@php
    $colors = [
        'active' => 'bg-[#E5F7E9] text-[#1F7A45]',
        'suspended' => 'bg-[#FDECEC] text-[#9E1B1B]',
        'unavailable' => 'bg-[#FFF2CC] text-[#7A5B00]',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold '.($colors[$status->value] ?? 'bg-slate-100 text-slate-600')]) }}>
    {{ $status->label() }}
</span>
