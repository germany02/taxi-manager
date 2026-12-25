<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Affectations</h1>
            <p class="mt-1 text-sm text-slate-500">Véhicule confié au chauffeur, période et versement journalier convenu.</p>
        </div>
        @if (auth()->user()?->canWriteFleet())
            <a href="{{ route('assignments.create') }}" class="rounded-lg bg-[#163a6b] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Nouvelle affectation</a>
        @endif
    </div>

    @if (session('status'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    @if (session('error'))
        <p class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</p>
    @endif

    <div class="grid gap-3 md:grid-cols-3">
        <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">En cours</p>
            <p class="mt-2 text-2xl font-semibold text-[#14538C]">{{ $currentCount }}</p>
            <p class="mt-1 text-sm text-[#14538C]/80">Chauffeur et véhicule liés aujourd’hui</p>
        </article>
        <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Terminées</p>
            <p class="mt-2 text-2xl font-semibold text-[#092849]">{{ $closedCount }}</p>
            <p class="mt-1 text-sm text-slate-500">Périodes déjà closes</p>
        </article>
        <article @class([
            'rounded-2xl border p-4 shadow-sm',
            'border-[#B7E0C4] bg-[#E5F7E9]' => $missingCount === 0,
            'border-[#F0C9C9] bg-[#FDECEC]' => $missingCount > 0,
        ])>
            <p @class([
                'text-xs font-semibold uppercase tracking-wide',
                'text-[#1F7A45]' => $missingCount === 0,
                'text-[#9E1B1B]' => $missingCount > 0,
            ])>Versement à définir</p>
            <p @class([
                'mt-2 text-2xl font-semibold',
                'text-[#1F7A45]' => $missingCount === 0,
                'text-[#9E1B1B]' => $missingCount > 0,
            ])>{{ $missingCount }}</p>
            <p @class([
                'mt-1 text-sm',
                'text-[#1F7A45]/80' => $missingCount === 0,
                'text-[#9E1B1B]/80' => $missingCount > 0,
            ])>Affectations en cours sans montant journalier</p>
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
            <button type="button" wire:click="$set('filter', '')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $filter === '',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $filter !== '',
            ])>Toutes</button>
            <button type="button" wire:click="filterStatus('current')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $filter === 'current',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $filter !== 'current',
            ])>
                En cours
                <span class="ml-1 text-xs opacity-80">{{ $currentCount }}</span>
            </button>
            <button type="button" wire:click="filterStatus('closed')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $filter === 'closed',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $filter !== 'closed',
            ])>
                Terminées
                <span class="ml-1 text-xs opacity-80">{{ $closedCount }}</span>
            </button>
            <button type="button" wire:click="filterStatus('missing')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $filter === 'missing',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $filter !== 'missing',
            ])>
                Versement à définir
                <span class="ml-1 text-xs opacity-80">{{ $missingCount }}</span>
            </button>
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
                <input id="search" type="search" wire:model.live.debounce.300ms="search" placeholder="Chauffeur, plaque, modèle…" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
            </div>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
            SUIVI DES AFFECTATIONS
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Chauffeur</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Véhicule</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Début</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Fin</th>
                        <th class="border border-[#B7B7B7] bg-[#1D4F91] px-2.5 py-3 text-right">Versement / jour</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Situation</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assignments as $assignment)
                        @php
                            $situation = $assignment->situation();
                            $missingDaily = $assignment->daily_amount === null;
                        @endphp
                        <tr class="bg-white">
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5 font-medium text-slate-800">{{ $assignment->driver?->fullName() ?? '—' }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">
                                {{ $assignment->vehicle?->name() ?? '—' }}
                                <span class="block text-xs text-slate-500">{{ $assignment->vehicle?->plate }}</span>
                            </td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">{{ $assignment->started_on->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">{{ $assignment->ended_on?->format('d/m/Y') ?? '—' }}</td>
                            <td @class([
                                'whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-right font-semibold',
                                'bg-[#E7F3FF] text-[#215967]' => ! $missingDaily,
                                'bg-[#FDECEC] text-[#9E1B1B]' => $missingDaily,
                            ])>
                                {{ $missingDaily ? 'À définir' : \App\Services\RevenueSplit::money($assignment->daily_amount) }}
                            </td>
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-[#E5F7E9] text-[#1F7A45]' => $situation === 'En cours',
                                    'bg-[#E7F3FF] text-[#14538C]' => $situation === 'À venir',
                                    'bg-slate-100 text-slate-600' => $situation === 'Terminée',
                                ])>{{ $situation }}</span>
                            </td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-right">
                                <div class="flex flex-nowrap justify-end gap-3">
                                    @if (auth()->user()?->canWriteFleet())
                                    <a href="{{ route('assignments.edit', $assignment) }}" class="font-medium text-[#14538C] hover:underline">Modifier</a>
                                    @endif
                                    @if ($situation === 'En cours')
                                        <a href="{{ route('finance.remittances', ['chauffeur' => $assignment->driver_id, 'vehicule' => $assignment->vehicle_id]) }}" class="font-medium text-[#14538C] hover:underline">Versements</a>
                                    @endif
                                    @if (auth()->user()?->canWriteFleet() && $assignment->isCurrent() && $assignment->started_on->lte(today()))
                                        <button type="button" wire:click="close({{ $assignment->id }})" data-confirm="Clôturer l'affectation de {{ $assignment->driver?->fullName() }} au {{ today()->format('d/m/Y') }} ?" data-confirm-title="Clôture" data-confirm-accept="Clôturer" data-confirm-tone="danger" class="font-medium text-[#9E1B1B] hover:underline">
                                            Clôturer
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="border border-[#B7B7B7] px-4 py-10 text-center text-slate-500">Aucune affectation ne correspond à ces filtres.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>
        {{ $assignments->links() }}
    </div>
</div>
