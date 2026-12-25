<div>
    @if ($visible)
        <details class="relative">
            <summary class="relative flex h-10 w-10 cursor-pointer list-none items-center justify-center rounded-full border border-slate-200 text-slate-600 hover:bg-slate-50">
                <span class="sr-only">Alertes</span>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/>
                </svg>
                @if ($unreadCount > 0)
                    <span class="absolute -right-1 -top-1 inline-flex min-w-5 items-center justify-center rounded-full bg-[#9E1B1B] px-1 text-[11px] font-semibold text-white">{{ $unreadCount }}</span>
                @endif
            </summary>
            <div class="absolute right-0 z-30 mt-2 w-80 rounded-xl border border-slate-200 bg-white p-2 shadow-lg">
                <div class="flex items-center justify-between px-2 py-1.5">
                    <p class="text-sm font-semibold text-slate-800">Alertes</p>
                    <a href="{{ route('alerts') }}" class="text-xs font-medium text-[#14538C] hover:underline">Tout voir</a>
                </div>
                @forelse ($alerts as $alert)
                    <a href="{{ $alert->url ?: route('alerts') }}" class="block rounded-lg px-2 py-2 hover:bg-slate-50">
                        <p class="text-sm font-medium text-slate-800">{{ $alert->title }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $alert->message }}</p>
                    </a>
                @empty
                    <p class="px-2 py-4 text-center text-sm text-slate-500">Aucune alerte pour le moment.</p>
                @endforelse
            </div>
        </details>
    @endif
</div>
