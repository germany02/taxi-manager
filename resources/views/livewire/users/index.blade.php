<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Utilisateurs</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $isAdmin ? 'Comptes de la plateforme, des propriétaires et de votre propre espace.' : 'Comptes autorisés à se connecter, avec leur profil d\'accès.' }}</p>
        </div>
        <a href="{{ route('utilisateur.create') }}" class="rounded-lg bg-[#163a6b] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Ajouter un utilisateur</a>
    </div>

    @if (session('status'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif
    @if (session('access_code'))
        <div class="rounded-2xl border border-[#F0E0A8] bg-[#FFF2CC] p-4 text-sm text-[#7A5B00]">
            <p class="font-semibold">Code d'accès à communiquer</p>
            <p class="mt-1">E-mail : {{ session('access_email') }}</p>
            <p class="mt-1 text-lg font-semibold tracking-wide">{{ session('access_code') }}</p>
            <p class="mt-2">Ce code ne sera plus affiché. Transmettez-le directement à la personne concernée.</p>
        </div>
    @endif
    @error('account')
        <p class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p>
    @enderror

    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Utilisateurs</p>
            <p class="mt-2 text-2xl font-semibold text-[#092849]">{{ $totalCount }}</p>
            <p class="mt-1 text-sm text-slate-500">Comptes enregistrés</p>
        </article>
        <article class="rounded-2xl border border-[#B7E0C4] bg-[#E5F7E9] p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#1F7A45]">Actifs</p>
            <p class="mt-2 text-2xl font-semibold text-[#1F7A45]">{{ $activeCount }}</p>
            <p class="mt-1 text-sm text-[#1F7A45]/80">Peuvent se connecter</p>
        </article>
        <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">{{ $isAdmin ? 'Propriétaires' : 'Comptables' }}</p>
            <p class="mt-2 text-2xl font-semibold text-[#14538C]">{{ $isAdmin ? $ownerCount : $accountantCount }}</p>
            <p class="mt-1 text-sm text-[#14538C]/80">{{ $isAdmin ? 'Espaces indépendants' : 'Suivi financier' }}</p>
        </article>
        <article @class([
            'rounded-2xl border p-4 shadow-sm',
            'border-[#B7B7B7] bg-white' => $inactiveCount === 0,
            'border-[#F0C9C9] bg-[#FDECEC]' => $inactiveCount > 0,
        ])>
            <p @class([
                'text-xs font-semibold uppercase tracking-wide',
                'text-slate-500' => $inactiveCount === 0,
                'text-[#9E1B1B]' => $inactiveCount > 0,
            ])>Désactivés</p>
            <p @class([
                'mt-2 text-2xl font-semibold',
                'text-[#092849]' => $inactiveCount === 0,
                'text-[#9E1B1B]' => $inactiveCount > 0,
            ])>{{ $inactiveCount }}</p>
            <p @class([
                'mt-1 text-sm',
                'text-slate-500' => $inactiveCount === 0,
                'text-[#9E1B1B]/80' => $inactiveCount > 0,
            ])>Accès fermé</p>
        </article>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm font-medium text-slate-700">Suivi</p>
            @if ($filtersActive)
                <button type="button" wire:click="resetFilters" class="text-sm font-medium text-[#14538C] hover:underline">Réinitialiser les filtres</button>
            @endif
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" wire:click="$set('role', '')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $role === '',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $role !== '',
            ])>Tous</button>
            @if ($isAdmin)
            <button type="button" wire:click="filterRole('admin')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $role === 'admin',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $role !== 'admin',
            ])>
                Administrateurs
                <span class="ml-1 text-xs opacity-80">{{ $adminCount }}</span>
            </button>
            <button type="button" wire:click="filterRole('owner')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $role === 'owner',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $role !== 'owner',
            ])>
                Propriétaires
                <span class="ml-1 text-xs opacity-80">{{ $ownerCount }}</span>
            </button>
            @endif
            <button type="button" wire:click="filterRole('manager')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $role === 'manager',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $role !== 'manager',
            ])>
                Gestionnaires
                <span class="ml-1 text-xs opacity-80">{{ $managerCount }}</span>
            </button>
            <button type="button" wire:click="filterRole('accountant')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $role === 'accountant',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $role !== 'accountant',
            ])>
                Comptables
                <span class="ml-1 text-xs opacity-80">{{ $accountantCount }}</span>
            </button>
            <button type="button" wire:click="filterRole('driver')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $role === 'driver',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $role !== 'driver',
            ])>
                Chauffeurs
                <span class="ml-1 text-xs opacity-80">{{ $driverCount }}</span>
            </button>
            <button type="button" wire:click="filterActive('1')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $active === '1',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $active !== '1',
            ])>
                Actifs
                <span class="ml-1 text-xs opacity-80">{{ $activeCount }}</span>
            </button>
            <button type="button" wire:click="filterActive('0')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $active === '0',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $active !== '0',
            ])>
                Désactivés
                <span class="ml-1 text-xs opacity-80">{{ $inactiveCount }}</span>
            </button>
        </div>
        <div class="mt-4">
            <label for="search" class="mb-1.5 block text-sm font-medium text-slate-700">Recherche</label>
            <input id="search" type="search" wire:model.live.debounce.300ms="search" placeholder="Nom ou e-mail" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C] md:max-w-md">
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
            SUIVI DES UTILISATEURS
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Nom</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Identifiant</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Profil</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">État</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr class="bg-white">
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 font-medium text-slate-800">{{ $user->name }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">{{ $user->username ?: $user->email }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">{{ $user->roleLabel() }}</td>
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5">
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-medium',
                                    'bg-[#E5F7E9] text-[#1F7A45]' => $user->is_active,
                                    'bg-[#FDECEC] text-[#9E1B1B]' => ! $user->is_active,
                                ])>{{ $user->is_active ? 'Actif' : 'Désactivé' }}</span>
                            </td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-right">
                                <div class="flex flex-nowrap justify-end gap-3">
                                    <a href="{{ route('utilisateur.edit', $user) }}" class="font-medium text-[#14538C] hover:underline">Modifier</a>
                                    @if ($user->usesAccessCode() && auth()->user()?->hasOwnSpace() && $user->owner_id === auth()->id())
                                        <button type="button" wire:click="resetAccessCode({{ $user->id }})" data-confirm="Générer un nouveau code pour {{ $user->name }} ?" data-confirm-title="Réinitialisation" data-confirm-accept="Générer un nouveau code" class="font-medium text-[#14538C] hover:underline">Réinitialiser</button>
                                    @endif
                                    @if ($user->is_active)
                                        <button type="button" wire:click="deactivate({{ $user->id }})" data-confirm="Désactiver le compte de {{ $user->name }} ?" data-confirm-title="Désactivation" data-confirm-accept="Désactiver" data-confirm-tone="danger" class="font-medium text-[#9E1B1B] hover:underline">Désactiver</button>
                                    @else
                                        <button type="button" wire:click="reactivate({{ $user->id }})" data-confirm="Réactiver le compte de {{ $user->name }} ?" data-confirm-title="Activation" data-confirm-accept="Réactiver" class="font-medium text-[#1F7A45] hover:underline">Réactiver</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="border border-[#B7B7B7] px-4 py-10 text-center text-slate-500">Aucun utilisateur ne correspond à ces critères.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($users->total() > 0)
                    <tfoot>
                        <tr class="bg-[#092849] text-sm font-semibold text-white">
                            <td class="border border-[#B7B7B7] px-2.5 py-3" colspan="5">
                                {{ $users->total() }} utilisateur{{ $users->total() > 1 ? 's' : '' }}
                                · affichage de {{ $users->firstItem() }} à {{ $users->lastItem() }}
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div>
        {{ $users->links() }}
    </div>
</div>
