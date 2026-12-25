<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Recettes par chauffeur</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $periodLabel }} · une ligne par chauffeur, avec le cumul des jours saisis.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            @include('livewire.finance.partials.nav')
            @if (auth()->user()?->canWriteFinance())
                <a href="{{ route('finance.receipts.daily') }}" class="rounded-lg bg-[#163a6b] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Saisie du mois</a>
            @endif
        </div>
    </div>

    @if (session('status'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    @include('livewire.finance.partials.period')

    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total des recettes</p>
            <p class="mt-2 text-2xl font-semibold text-[#092849]">{{ \App\Services\RevenueSplit::money($total) }}</p>
            <p class="mt-1 text-sm text-slate-500">Cumul de {{ $count }} recette{{ $count > 1 ? 's' : '' }} · encaissé {{ \App\Services\RevenueSplit::money($collectedTotal) }}</p>
        </article>
        <article class="rounded-2xl border border-[#E6D7A2] bg-[#FFF2CC] p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#7A5B00]">Chauffeur {{ \App\Services\RevenueSplit::driverPercent() }} %</p>
            <p class="mt-2 text-2xl font-semibold text-[#7A5B00]">{{ \App\Services\RevenueSplit::money($driverTotal) }}</p>
            <p class="mt-1 text-sm text-[#7A5B00]/80">Part conservée par le chauffeur</p>
        </article>
        <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Propriétaire {{ \App\Services\RevenueSplit::ownerPercent() }} %</p>
            <p class="mt-2 text-2xl font-semibold text-[#14538C]">{{ \App\Services\RevenueSplit::money($ownerTotal) }}</p>
            <p class="mt-1 text-sm text-[#14538C]/80">Part à reverser au propriétaire</p>
        </article>
        @if (auth()->user()?->canViewRemittances())
        <article @class([
            'rounded-2xl border p-4 shadow-sm',
            'border-[#B7E0C4] bg-[#E5F7E9]' => \App\Services\RevenueSplit::cents($pendingTotal) === 0,
            'border-[#F0C9C9] bg-[#FDECEC]' => \App\Services\RevenueSplit::cents($pendingTotal) > 0,
        ])>
            <p @class([
                'text-xs font-semibold uppercase tracking-wide',
                'text-[#1F7A45]' => \App\Services\RevenueSplit::cents($pendingTotal) === 0,
                'text-[#9E1B1B]' => \App\Services\RevenueSplit::cents($pendingTotal) > 0,
            ])>Reste à verser</p>
            <p @class([
                'mt-2 text-2xl font-semibold',
                'text-[#1F7A45]' => \App\Services\RevenueSplit::cents($pendingTotal) === 0,
                'text-[#9E1B1B]' => \App\Services\RevenueSplit::cents($pendingTotal) > 0,
            ])>{{ \App\Services\RevenueSplit::money($pendingTotal) }}</p>
            <p @class([
                'mt-1 text-sm',
                'text-[#1F7A45]/80' => \App\Services\RevenueSplit::cents($pendingTotal) === 0,
                'text-[#9E1B1B]/80' => \App\Services\RevenueSplit::cents($pendingTotal) > 0,
            ])>Sur la part propriétaire</p>
        </article>
        @endif
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm font-medium text-slate-700">Suivi</p>
            @if ($filtersActive)
                <button type="button" wire:click="resetFilters" class="text-sm font-medium text-[#2f6bff] hover:underline">Réinitialiser les filtres</button>
            @endif
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" wire:click="$set('status', '')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $status === '',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $status !== '',
            ])>Toutes</button>
            @if (auth()->user()?->canViewRemittances())
            <button type="button" wire:click="filterStatus('pending')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $status === 'pending',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $status !== 'pending',
            ])>
                Reste à verser
                <span class="ml-1 text-xs opacity-80">{{ $pendingCount }}</span>
            </button>
            @endif
            <button type="button" wire:click="filterStatus('uncollected')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $status === 'uncollected',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $status !== 'uncollected',
            ])>
                Non encaissées
                <span class="ml-1 text-xs opacity-80">{{ $uncollectedCount }}</span>
            </button>
            @if (auth()->user()?->canViewRemittances())
            <button type="button" wire:click="filterStatus('settled')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $status === 'settled',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $status !== 'settled',
            ])>
                Versées
                <span class="ml-1 text-xs opacity-80">{{ $settledCount }}</span>
            </button>
            @endif
        </div>

        <div class="mt-4 grid gap-3 md:grid-cols-3">
            <div>
                <label for="driver" class="mb-1.5 block text-sm font-medium text-slate-700">Chauffeur</label>
                <select id="driver" wire:model.live="driverId" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    <option value="">Tous les chauffeurs</option>
                    @foreach ($drivers as $driver)
                        <option value="{{ $driver->id }}">{{ $driver->fullName() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="vehicle" class="mb-1.5 block text-sm font-medium text-slate-700">Véhicule</label>
                <select id="vehicle" wire:model.live="vehicleId" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    <option value="">Tous les véhicules</option>
                    @foreach ($vehicles as $vehicle)
                        <option value="{{ $vehicle->id }}">{{ $vehicle->name() }} · {{ $vehicle->plate }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="search" class="mb-1.5 block text-sm font-medium text-slate-700">Recherche</label>
                <input id="search" type="search" wire:model.live.debounce.300ms="search" placeholder="Chauffeur, plaque, note…" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
            </div>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
            SUIVI DES RECETTES
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Chauffeur</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Véhicule</th>
                        <th class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-3 text-right">Jours saisis</th>
                        <th class="border border-[#B7B7B7] bg-[#1D4F91] px-2.5 py-3 text-right">Total des recettes</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-right">Encaissé</th>
                        <th class="whitespace-nowrap border border-[#B7B7B7] bg-[#8A6A12] px-2.5 py-3 text-right">{{ \App\Services\RevenueSplit::driverPercent() }}&nbsp;%</th>
                        <th class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-3 text-right">{{ \App\Services\RevenueSplit::ownerPercent() }}&nbsp;%</th>
                        @if (auth()->user()?->canViewRemittances())
                        <th class="whitespace-nowrap border border-[#B7B7B7] bg-[#1F7A45] px-2.5 py-3 text-right">Reste</th>
                        @endif
                        <th class="border border-[#B7B7B7] px-2.5 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($groups as $group)
                        @php
                            $remaining = \App\Services\RevenueSplit::cents($group['remaining']);
                            $collected = \App\Services\RevenueSplit::cents($group['collected']);
                            $amount = \App\Services\RevenueSplit::cents($group['amount']);
                        @endphp
                        <tr class="bg-white">
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5 font-medium text-slate-800">
                                {{ $group['driver_name'] }}
                            </td>
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">
                                {{ $group['vehicles'] }}
                            </td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-right text-slate-700">
                                {{ $group['days'] }} jour{{ $group['days'] > 1 ? 's' : '' }}
                            </td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] bg-[#E7F3FF] px-2.5 py-2.5 text-right font-semibold text-[#215967]">{{ \App\Services\RevenueSplit::money($group['amount']) }}</td>
                            <td @class([
                                'whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-right',
                                'font-medium text-[#9E1B1B]' => $collected < $amount,
                                'text-slate-700' => $collected >= $amount,
                            ])>{{ \App\Services\RevenueSplit::money($group['collected']) }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] bg-[#FFF2CC] px-2.5 py-2.5 text-right font-medium text-[#7A5B00]">{{ \App\Services\RevenueSplit::money($group['driver_share']) }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-right text-slate-700">{{ \App\Services\RevenueSplit::money($group['owner_share']) }}</td>
                            @if (auth()->user()?->canViewRemittances())
                            <td @class([
                                'whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-right font-semibold',
                                'bg-[#E5F7E9] text-[#1F7A45]' => $remaining === 0,
                                'bg-[#FDECEC] text-[#9E1B1B]' => $remaining > 0,
                            ])>{{ \App\Services\RevenueSplit::money($group['remaining']) }}</td>
                            @endif
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5 text-right">
                                @if ($group['driver_id'] && auth()->user()?->canViewFleet())
                                    <a href="{{ route('drivers.show', $group['driver_id']) }}" class="font-medium text-[#14538C] hover:underline">Voir</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()?->canViewRemittances() ? 9 : 8 }}" class="border border-[#B7B7B7] px-4 py-10 text-center text-slate-500">Aucune recette ne correspond à ces filtres.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($lineCount > 0)
                    <tfoot>
                        <tr class="bg-[#092849] text-sm font-semibold text-white">
                            <td class="border border-[#B7B7B7] px-2.5 py-3" colspan="3">Total · {{ $lineCount }} chauffeur{{ $lineCount > 1 ? 's' : '' }} · {{ $dayCount }} jour{{ $dayCount > 1 ? 's' : '' }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-3 text-right">{{ \App\Services\RevenueSplit::money($total) }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-3 text-right">{{ \App\Services\RevenueSplit::money($collectedTotal) }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-3 text-right">{{ \App\Services\RevenueSplit::money($driverTotal) }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-3 text-right">{{ \App\Services\RevenueSplit::money($ownerTotal) }}</td>
                            @if (auth()->user()?->canViewRemittances())
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-3 text-right">{{ \App\Services\RevenueSplit::money($pendingTotal) }}</td>
                            @endif
                            <td class="border border-[#B7B7B7] px-2.5 py-3"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div>
        {{ $groups->links() }}
    </div>
</div>
