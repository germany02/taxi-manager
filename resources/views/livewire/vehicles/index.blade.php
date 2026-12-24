<div class="space-y-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Véhicules</h1>
            <p class="mt-1 text-sm text-slate-500">Immatriculation, identité et documents du parc.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('assignments') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700">Affectations</a>
            @if (auth()->user()?->canWriteFleet())
            <a href="{{ route('vehicles.create') }}" class="inline-flex items-center justify-center rounded-lg bg-[#2f6bff] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#2457d6]">
                Ajouter un véhicule
            </a>
            @endif
        </div>
    </div>

    @if (session('status'))
        <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid gap-3 md:grid-cols-[1fr_14rem_auto]">
            <div>
                <label for="search" class="mb-1.5 block text-sm font-medium text-slate-700">Recherche</label>
                <input id="search" type="search" wire:model.live.debounce.300ms="search" placeholder="Immatriculation, marque ou modèle" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
            </div>
            <div>
                <label for="status" class="mb-1.5 block text-sm font-medium text-slate-700">État</label>
                <select id="status" wire:model.live="status" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
                    <option value="">Tous les états</option>
                    @foreach ($statuses as $vehicleStatus)
                        <option value="{{ $vehicleStatus->value }}">{{ $vehicleStatus->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="button" wire:click="resetFilters" class="w-full rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">
                    Réinitialiser
                </button>
            </div>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-[1100px] w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Immatriculation</th>
                        <th class="px-4 py-3 font-medium">Marque</th>
                        <th class="px-4 py-3 font-medium">Modèle</th>
                        <th class="px-4 py-3 font-medium">Année</th>
                        <th class="px-4 py-3 font-medium">Assurance</th>
                        <th class="px-4 py-3 font-medium">Visite technique</th>
                        <th class="px-4 py-3 font-medium">État</th>
                        <th class="px-4 py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($vehicles as $vehicle)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-900">{{ $vehicle->plate }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $vehicle->brand }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $vehicle->model }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $vehicle->year }}</td>
                            <td @class(['whitespace-nowrap px-4 py-3', 'font-medium text-red-600' => $vehicle->insuranceExpired(), 'text-slate-600' => ! $vehicle->insuranceExpired()])>
                                {{ $vehicle->insurance_expires_on?->locale('fr')->isoFormat('D MMM YYYY') }}
                            </td>
                            <td @class(['whitespace-nowrap px-4 py-3', 'font-medium text-red-600' => $vehicle->inspectionExpired(), 'text-slate-600' => ! $vehicle->inspectionExpired()])>
                                {{ $vehicle->inspection_expires_on?->locale('fr')->isoFormat('D MMM YYYY') }}
                            </td>
                            <td class="px-4 py-3"><x-vehicle-status :status="$vehicle->status" /></td>
                            <td class="px-4 py-3">
                                <div class="flex flex-nowrap gap-2">
                                    <a href="{{ route('vehicles.show', $vehicle) }}" class="whitespace-nowrap rounded-lg bg-[#2f6bff] px-2.5 py-1.5 text-xs font-semibold text-white">Voir</a>
                                    @if (auth()->user()?->canWriteFleet())
                                    <a href="{{ route('vehicles.edit', $vehicle) }}" class="whitespace-nowrap rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700">Modifier</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-500">Aucun véhicule ne correspond à cette recherche.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($vehicles->total() > 0)
            <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
                <p>Affichage de {{ $vehicles->firstItem() }} à {{ $vehicles->lastItem() }} sur {{ $vehicles->total() }}</p>
                <div class="flex gap-2">
                    <button type="button" wire:click="previousPage" @disabled($vehicles->onFirstPage()) class="rounded-lg border border-slate-200 px-3 py-1.5 disabled:opacity-40">Précédent</button>
                    <button type="button" wire:click="nextPage" @disabled(! $vehicles->hasMorePages()) class="rounded-lg border border-slate-200 px-3 py-1.5 disabled:opacity-40">Suivant</button>
                </div>
            </div>
        @endif
    </div>
</div>
