<div class="mx-auto max-w-3xl space-y-5">
    <div>
        <a href="{{ route('assignments') }}" class="text-sm font-medium text-[#14538C] hover:underline">Retour aux affectations</a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">{{ $editing ? 'Modifier l’affectation' : 'Nouvelle affectation' }}</h1>
        <p class="mt-1 text-sm text-slate-500">Un chauffeur et un véhicule ne peuvent pas avoir deux affectations qui se chevauchent.</p>
    </div>

    <form wire:submit="save" data-confirm="{{ $editing ? 'Enregistrer les modifications de cette affectation ?' : 'Enregistrer cette nouvelle affectation ?' }}" data-confirm-title="{{ $editing ? 'Modification' : 'Ajout' }}" data-confirm-accept="Enregistrer" class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-5 py-3 text-center text-base font-semibold tracking-wide text-white">
            {{ $editing ? 'MODIFIER L’AFFECTATION' : 'SAISIE D’UNE AFFECTATION' }}
        </div>

        <div class="space-y-5 p-5">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="driver_id" class="mb-1.5 block text-sm font-medium text-slate-700">Chauffeur</label>
                    <select id="driver_id" wire:model="driver_id" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        <option value="">Choisir un chauffeur</option>
                        @foreach ($drivers as $driver)
                            <option value="{{ $driver->id }}">{{ $driver->fullName() }} — {{ $driver->status->label() }}</option>
                        @endforeach
                    </select>
                    @error('driver_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="vehicle_id" class="mb-1.5 block text-sm font-medium text-slate-700">Véhicule</label>
                    <select id="vehicle_id" wire:model="vehicle_id" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        <option value="">Choisir un véhicule</option>
                        @foreach ($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}">{{ $vehicle->plate }} · {{ $vehicle->name() }} — {{ $vehicle->status->label() }}</option>
                        @endforeach
                    </select>
                    @error('vehicle_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="started_on" class="mb-1.5 block text-sm font-medium text-slate-700">Date de début</label>
                    <input id="started_on" type="date" wire:model="started_on" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    @error('started_on') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ended_on" class="mb-1.5 block text-sm font-medium text-slate-700">Date de fin</label>
                    <input id="ended_on" type="date" wire:model="ended_on" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    <p class="mt-1 text-xs text-slate-400">Laisser vide pour une affectation encore ouverte.</p>
                    @error('ended_on') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="rounded-xl border border-[#B7D4F0] bg-[#E7F3FF] p-4">
                <label for="daily_amount" class="mb-1.5 block text-sm font-medium text-slate-700">Versement journalier convenu (FCFA)</label>
                <input id="daily_amount" type="number" min="0" step="0.01" wire:model="daily_amount" placeholder="17000" class="w-full rounded-lg border border-[#B7D4F0] bg-white px-3 py-2.5 text-sm font-semibold text-[#215967] outline-none focus:border-[#14538C] sm:w-56">
                <p class="mt-1 text-sm text-slate-600">Montant que le chauffeur doit remettre au propriétaire à la fin de chaque journée.</p>
                @error('daily_amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex flex-wrap justify-end gap-3">
                <a href="{{ route('assignments') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">Annuler</a>
                <button type="submit" class="rounded-lg bg-[#163a6b] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Enregistrer</button>
            </div>
        </div>
    </form>
</div>
