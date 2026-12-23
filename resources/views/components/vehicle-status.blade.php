@props(['status'])

@php
    $colors = [
        'available' => 'bg-emerald-50 text-emerald-700',
        'assigned' => 'bg-blue-50 text-[#2f6bff]',
        'broken' => 'bg-red-50 text-red-700',
        'maintenance' => 'bg-amber-50 text-amber-700',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium '.($colors[$status->value] ?? 'bg-slate-100 text-slate-600')]) }}>
    {{ $status->label() }}
</span>
