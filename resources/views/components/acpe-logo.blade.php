@props(['class' => 'h-12 w-12'])

<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 64 64" fill="none" aria-hidden="true">
    <circle cx="20" cy="24" r="8" fill="#3DDC97"/>
    <circle cx="36" cy="18" r="8" fill="#F5B942"/>
    <circle cx="46" cy="30" r="8" fill="#3B82F6"/>
    <path d="M12 48c2.2-7 7.2-10 14-10 3.2 0 6 .8 8.4 2.2C36.6 38.8 39.6 38 43 38c6.2 0 11 3.2 13 9" stroke="#1B4F9C" stroke-width="4" stroke-linecap="round"/>
    <path d="M18 46c1.4-4 4.2-6 8-6 2 0 3.8.6 5.2 1.6" stroke="#16A34A" stroke-width="4" stroke-linecap="round"/>
</svg>
