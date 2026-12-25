<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Chauffeurs</h1>
            <p class="mt-1 text-sm text-slate-500">Fiches, permis, statut et véhicule actuellement confié.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('assignments') }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Affectations</a>
            @if (auth()->user()?->canWriteFleet())
                <a href="{{ route('drivers.create') }}" class="rounded-lg bg-[#163a6b] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Ajouter un chauffeur</a>
            @endif
        </div>
    </div>

    @if (session('status'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Chauffeurs</p>
            <p class="mt-2 text-2xl font-semibold text-[#092849]">{{ $totalCount }}</p>
            <p class="mt-1 text-sm text-slate-500">Fiches enregistrées</p>
        </article>
        <article class="rounded-2xl border border-[#B7E0C4] bg-[#E5F7E9] p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#1F7A45]">Actifs</p>
            <p class="mt-2 text-2xl font-semibold text-[#1F7A45]">{{ $activeCount }}</p>
            <p class="mt-1 text-sm text-[#1F7A45]/80">Peuvent recevoir une affectation</p>
        </article>
        <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Affectés</p>
            <p class="mt-2 text-2xl font-semibold text-[#14538C]">{{ $assignedCount }}</p>
            <p class="mt-1 text-sm text-[#14538C]/80">Ont un véhicule en cours</p>
        </article>
        <article @class([
            'rounded-2xl border p-4 shadow-sm',
            'border-[#B7E0C4] bg-[#E5F7E9]' => $expiredCount === 0,
            'border-[#F0C9C9] bg-[#FDECEC]' => $expiredCount > 0,
        ])>
            <p @class([
                'text-xs font-semibold uppercase tracking-wide',
                'text-[#1F7A45]' => $expiredCount === 0,
                'text-[#9E1B1B]' => $expiredCount > 0,
            ])>Permis expirés</p>
            <p @class([
                'mt-2 text-2xl font-semibold',
                'text-[#1F7A45]' => $expiredCount === 0,
                'text-[#9E1B1B]' => $expiredCount > 0,
            ])>{{ $expiredCount }}</p>
            <p @class([
                'mt-1 text-sm',
                'text-[#1F7A45]/80' => $expiredCount === 0,
                'text-[#9E1B1B]/80' => $expiredCount > 0,
            ])>À renouveler avant de conduire</p>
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
            <button type="button" wire:click="$set('status', '')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $status === '',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $status !== '',
            ])>Tous</button>
            <button type="button" wire:click="filterStatus('active')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $status === 'active',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $status !== 'active',
            ])>
                Actifs
                <span class="ml-1 text-xs opacity-80">{{ $activeCount }}</span>
            </button>
            <button type="button" wire:click="filterStatus('suspended')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $status === 'suspended',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $status !== 'suspended',
            ])>
                Suspendus
                <span class="ml-1 text-xs opacity-80">{{ $suspendedCount }}</span>
            </button>
            <button type="button" wire:click="filterStatus('unavailable')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $status === 'unavailable',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $status !== 'unavailable',
            ])>
                Indisponibles
                <span class="ml-1 text-xs opacity-80">{{ $unavailableCount }}</span>
            </button>
        </div>
        <div class="mt-4">
            <label for="search" class="mb-1.5 block text-sm font-medium text-slate-700">Recherche</label>
            <input id="search" type="search" wire:model.live.debounce.300ms="search" placeholder="Nom, téléphone, permis ou quartier" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C] md:max-w-md">
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
            SUIVI DES CHAUFFEURS
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Chauffeur</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Téléphone</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Quartier</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Permis</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Véhicule</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Statut</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Accès</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($drivers as $driver)
                        @php($current = $driver->assignments->first())
                        <tr class="bg-white">
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5 font-medium text-slate-800">
                                <a href="{{ route('drivers.show', $driver) }}" class="hover:underline">{{ $driver->fullName() }}</a>
                            </td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">{{ $driver->phone }}</td>
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">{{ $driver->city }}</td>
                            <td @class([
                                'whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5',
                                'bg-[#FDECEC] font-semibold text-[#9E1B1B]' => $driver->licenseExpired(),
                                'text-slate-700' => ! $driver->licenseExpired(),
                            ])>
                                {{ $driver->license_number }}
                                <span class="block text-xs {{ $driver->licenseExpired() ? 'text-[#9E1B1B]' : 'text-slate-500' }}">
                                    Cat. {{ $driver->license_category }}
                                    @if ($driver->license_expires_on)
                                        · {{ $driver->license_expires_on->format('d/m/Y') }}
                                    @endif
                                    @if ($driver->licenseExpired())
                                        · Expiré
                                    @endif
                                </span>
                            </td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">
                                @if ($current?->vehicle)
                                    {{ $current->vehicle->name() }}
                                    <span class="block text-xs text-slate-500">{{ $current->vehicle->plate }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5">
                                <x-driver-status :status="$driver->status" />
                            </td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">
                                @if (! $driver->account)
                                    Aucun accès
                                @elseif ($driver->account->is_active)
                                    Accès actif
                                @else
                                    Accès désactivé
                                @endif
                            </td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-right">
                                <div class="flex flex-nowrap justify-end gap-3">
                                    <a href="{{ route('drivers.show', $driver) }}" class="font-medium text-[#14538C] hover:underline">Voir</a>
                                    @if (auth()->user()?->canWriteFleet())
                                    <a href="{{ route('drivers.edit', $driver) }}" class="font-medium text-[#14538C] hover:underline">Modifier</a>
                                    @if ($driver->status !== \App\Enums\DriverStatus::Unavailable)
                                        <button type="button" wire:click="deactivate({{ $driver->id }})" data-confirm="Désactiver la fiche de {{ $driver->fullName() }} ?" data-confirm-title="Désactivation" data-confirm-accept="Désactiver" data-confirm-tone="danger" class="font-medium text-[#9E1B1B] hover:underline">
                                            Désactiver
                                        </button>
                                    @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="border border-[#B7B7B7] px-4 py-10 text-center text-slate-500">Aucun chauffeur ne correspond à cette recherche.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($drivers->total() > 0)
                    <tfoot>
                        <tr class="bg-[#092849] text-sm font-semibold text-white">
                            <td class="border border-[#B7B7B7] px-2.5 py-3" colspan="8">
                                {{ $drivers->total() }} chauffeur{{ $drivers->total() > 1 ? 's' : '' }}
                                · affichage de {{ $drivers->firstItem() }} à {{ $drivers->lastItem() }}
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div>
        {{ $drivers->links() }}
    </div>
</div>
