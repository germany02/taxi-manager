@php
    $user = auth()->user();
    $links = $user?->isDriver()
        ? [
            ['route' => 'driver.space', 'label' => 'Mon espace', 'icon' => 'home', 'pattern' => 'driver.space'],
            ['route' => 'access.change', 'label' => 'Mon code', 'icon' => 'user', 'pattern' => 'access.change'],
        ]
        : ($user?->isAdmin()
            ? [
                ['route' => 'home', 'label' => 'Tableau de bord', 'icon' => 'home', 'pattern' => 'home'],
                ['route' => 'drivers', 'label' => 'Chauffeurs', 'icon' => 'users', 'pattern' => 'drivers*', 'fleet' => true],
                ['route' => 'vehicles', 'label' => 'Véhicules', 'icon' => 'car', 'pattern' => ['vehicles*', 'assignments*'], 'fleet' => true],
                ['route' => 'finance.receipts.daily', 'label' => 'Saisie', 'icon' => 'wallet', 'pattern' => 'finance.receipts.daily', 'saisie' => true],
                ['route' => 'finance.receipts', 'label' => 'Recettes', 'icon' => 'wallet', 'pattern' => ['finance.receipts', 'finance.receipts.show', 'finance.receipts.edit'], 'receipts' => true],
                ['route' => 'finance.remittances', 'label' => 'Versements', 'icon' => 'wallet', 'pattern' => 'finance.remittances*', 'remittances' => true],
                ['route' => 'finance', 'label' => 'Finances', 'icon' => 'wallet', 'pattern' => ['finance', 'finance.expenses*', 'finance.report*'], 'finance' => true],
                ['route' => 'reports', 'label' => 'Rapports', 'icon' => 'chart', 'pattern' => 'reports*', 'reports' => true],
                ['route' => 'alerts', 'label' => 'Alertes', 'icon' => 'bell', 'pattern' => 'alerts', 'fleet' => true],
                ['route' => 'utilisateur', 'label' => 'Utilisateurs', 'icon' => 'user', 'pattern' => 'utilisateur*'],
                ['route' => 'roles', 'label' => 'Rôles', 'icon' => 'users', 'pattern' => 'roles*'],
                ['route' => 'permissions', 'label' => 'Permissions', 'icon' => 'shield', 'pattern' => 'permissions*'],
                ['route' => 'settings', 'label' => 'Paramètres', 'icon' => 'cog', 'pattern' => 'settings*'],
            ]
            : [
                ['route' => 'home', 'label' => 'Tableau de bord', 'icon' => 'home', 'pattern' => 'home'],
                ['route' => 'drivers', 'label' => 'Chauffeurs', 'icon' => 'users', 'pattern' => 'drivers*', 'fleet' => true],
                ['route' => 'vehicles', 'label' => 'Véhicules', 'icon' => 'car', 'pattern' => ['vehicles*', 'assignments*'], 'fleet' => true],
                ['route' => 'finance.receipts.daily', 'label' => 'Saisie', 'icon' => 'wallet', 'pattern' => 'finance.receipts.daily', 'saisie' => true],
                ['route' => 'finance.receipts', 'label' => 'Recettes', 'icon' => 'wallet', 'pattern' => ['finance.receipts', 'finance.receipts.show', 'finance.receipts.edit'], 'receipts' => true],
                ['route' => 'finance.remittances', 'label' => 'Versements', 'icon' => 'wallet', 'pattern' => 'finance.remittances*', 'remittances' => true],
                ['route' => 'finance', 'label' => 'Finances', 'icon' => 'wallet', 'pattern' => ['finance', 'finance.expenses*', 'finance.report*'], 'finance' => true],
                ['route' => 'reports', 'label' => 'Rapports', 'icon' => 'chart', 'pattern' => 'reports*', 'reports' => true],
                ['route' => 'alerts', 'label' => 'Alertes', 'icon' => 'bell', 'pattern' => 'alerts', 'fleet' => true],
                ['route' => 'utilisateur', 'label' => 'Utilisateurs', 'icon' => 'user', 'pattern' => 'utilisateur*', 'users' => true],
                ['route' => 'access.change', 'label' => 'Mon code', 'icon' => 'user', 'pattern' => 'access.change', 'code' => true],
                ['route' => 'settings', 'label' => 'Paramètres', 'icon' => 'cog', 'pattern' => 'settings*'],
            ]);
@endphp

<aside class="fixed inset-y-0 left-0 z-40 flex w-64 max-lg:-translate-x-full flex-col bg-[#163a6b] text-white transition-transform peer-checked:max-lg:translate-x-0">
    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5">
        @foreach ($links as $link)
            @continue(($link['users'] ?? false) && ! auth()->user()?->canManageUsers())
            @continue(($link['code'] ?? false) && ! auth()->user()?->usesAccessCode())
            @continue(($link['fleet'] ?? false) && ! auth()->user()?->canViewFleet())
            @continue(($link['saisie'] ?? false) && ! auth()->user()?->canWriteFinance())
            @continue(($link['receipts'] ?? false) && ! auth()->user()?->canViewReceipts())
            @continue(($link['remittances'] ?? false) && ! auth()->user()?->canViewRemittances())
            @continue(($link['finance'] ?? false) && ! auth()->user()?->canViewFinance())
            @continue(($link['reports'] ?? false) && ! auth()->user()?->canViewReports())
            <a
                href="{{ route($link['route']) }}"
                @class([
                    'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                    'bg-[#2f6bff] text-white' => request()->routeIs($link['pattern']),
                    'text-blue-100 hover:bg-white/10 hover:text-white' => ! request()->routeIs($link['pattern']),
                ])
                @if (request()->routeIs($link['pattern'])) aria-current="page" @endif
            >
                <x-nav-icon :name="$link['icon']" />
                {{ $link['label'] }}
            </a>
        @endforeach
    </nav>

    <div class="px-3 pb-4">
        <form method="POST" action="{{ route('logout') }}" data-confirm="Confirmer la déconnexion de Taxi Manager ?" data-confirm-title="Déconnexion" data-confirm-accept="Se déconnecter">
            @csrf
            <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-blue-100 transition hover:bg-white/10 hover:text-white">
                <x-nav-icon name="logout" />
                Déconnexion
            </button>
        </form>
    </div>

    <div class="border-t border-white/10 px-5 py-5">
        <svg class="mx-auto h-16 w-24 text-blue-200" viewBox="0 0 96 64" fill="none" aria-hidden="true">
            <path d="M14 40h58l8-12H28L14 40Z" stroke="currentColor" stroke-width="2"/>
            <path d="M28 28h36l6 8H22l6-8Z" fill="currentColor" opacity=".25"/>
            <circle cx="30" cy="44" r="5" stroke="currentColor" stroke-width="2"/>
            <circle cx="66" cy="44" r="5" stroke="currentColor" stroke-width="2"/>
            <path d="M38 24h8v4h-8z" fill="currentColor"/>
        </svg>
        <p class="mt-3 text-center text-xs leading-5 text-blue-100">ACPE, ensemble pour l'emploi et la mobilité</p>
    </div>
</aside>
