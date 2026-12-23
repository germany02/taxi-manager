@props([
    'label',
    'value',
    'hint' => null,
    'tone' => 'blue',
    'size' => 'text-3xl',
    'format' => null,
    'raw' => null,
])

@php
    $tones = [
        'blue' => 'bg-[#2f6bff]',
        'green' => 'bg-emerald-500',
        'amber' => 'bg-amber-500',
        'red' => 'bg-red-500',
    ];
@endphp

<article {{ $attributes->merge(['class' => 'flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm']) }}>
    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full text-white {{ $tones[$tone] ?? $tones['blue'] }}">
        {{ $icon }}
    </span>
    <div class="min-w-0">
        <p
            @class([$size, 'font-semibold tracking-tight text-slate-900'])
            @if ($format)
                data-count-up
                data-format="{{ $format }}"
                data-value="{{ $raw ?? $value }}"
            @endif
        >{{ $value }}</p>
        <p class="text-sm text-slate-500">{{ $label }}</p>
        @if ($hint)
            <p class="mt-0.5 text-xs text-slate-400">{{ $hint }}</p>
        @endif
    </div>
</article>
