<header class="sticky top-0 z-20 border-b border-slate-200 bg-white">
    <div class="flex items-center justify-between gap-4 px-4 py-3 sm:px-6">
        <div class="flex min-w-0 items-center gap-3">
            <label for="sidebar" class="inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-lg border border-slate-200 text-slate-600 lg:hidden">
                <span class="sr-only">Ouvrir le menu</span>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
            </label>

            <x-acpe-logo class="h-11 w-11 shrink-0" />

            <div class="min-w-0">
                <p class="truncate text-base font-semibold text-slate-900 sm:text-lg">Gestion des Chauffeurs de Taxi</p>
                <p class="hidden truncate text-xs text-slate-500 sm:block">Suivi, contrôle et gestion des chauffeurs et véhicules</p>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-3 sm:gap-5">
            <div class="hidden text-right sm:block">
                <p data-clock-date class="text-sm font-medium text-slate-700">{{ ucfirst(now()->locale('fr')->isoFormat('ddd D MMM YYYY')) }}</p>
                <p data-clock-time data-server-time="{{ now()->toIso8601String() }}" data-timezone="{{ config('app.timezone') }}" class="text-xs tabular-nums text-slate-400">{{ now()->format('H:i:s') }}</p>
            </div>

            <livewire:alert-bell />

            <details data-user-menu class="relative">
                <summary class="flex cursor-pointer list-none items-center gap-2 rounded-full py-1 pr-1 sm:pr-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#dbeafe] text-sm font-semibold text-[#1d4ed8]">
                        {{ auth()->user()->initials() }}
                    </span>
                    <span class="hidden text-sm font-medium text-slate-700 sm:inline">{{ auth()->user()->name }}</span>
                    <svg class="hidden h-4 w-4 text-slate-400 sm:block" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.17l3.71-3.94a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd"/>
                    </svg>
                </summary>
                <div class="absolute right-0 z-30 mt-2 w-56 rounded-xl border border-slate-200 bg-white p-2 shadow-lg">
                    <p class="px-2 py-1.5 text-sm font-medium text-slate-800">{{ auth()->user()->name }}</p>
                    <p class="px-2 text-xs text-slate-500">{{ auth()->user()->email }}</p>
                    <p class="px-2 pb-2 text-xs text-slate-400">{{ auth()->user()->roleLabel() }}</p>
                    @if (auth()->user()->usesAccessCode())
                        <a href="{{ route('access.change') }}" class="mb-1 block rounded-lg px-2 py-2 text-sm text-slate-700 hover:bg-slate-50">Changer mon code</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" data-confirm="Confirmer la déconnexion de Taxi Manager ?" data-confirm-title="Déconnexion" data-confirm-accept="Se déconnecter">
                        @csrf
                        <button type="submit" class="w-full rounded-lg px-2 py-2 text-left text-sm text-slate-700 hover:bg-slate-50">
                            Déconnexion
                        </button>
                    </form>
                </div>
            </details>
        </div>
    </div>
</header>
