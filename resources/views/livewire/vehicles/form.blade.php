<div class="mx-auto max-w-3xl space-y-4">
    <div>
        <a href="{{ route('vehicles') }}" class="text-sm font-medium text-[#2f6bff]">Retour à la liste</a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">{{ $editing ? 'Modifier la fiche' : 'Nouvelle fiche véhicule' }}</h1>
    </div>

    <form wire:submit="save" data-confirm="{{ $editing ? 'Enregistrer les modifications de cette fiche véhicule ?' : 'Enregistrer cette nouvelle fiche véhicule ?' }}" data-confirm-title="{{ $editing ? 'Modification' : 'Ajout' }}" data-confirm-accept="Enregistrer" class="space-y-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        @if ($canChooseOwner)
            <div>
                <label for="owner_id" class="mb-1.5 block text-sm font-medium text-slate-700">Propriétaire</label>
                <select id="owner_id" wire:model="owner_id" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff]">
                    <option value="">Parc administrateur</option>
                    @foreach ($owners as $owner)
                        <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                    @endforeach
                </select>
                @error('owner_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        @endif

        <fieldset class="space-y-4">
            <legend class="text-sm font-semibold uppercase tracking-wide text-slate-400">Identité</legend>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="plate" class="mb-1.5 block text-sm font-medium text-slate-700">Immatriculation</label>
                    <input id="plate" type="text" wire:model="plate" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm uppercase outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
                    @error('plate') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="year" class="mb-1.5 block text-sm font-medium text-slate-700">Année</label>
                    <input id="year" type="number" min="1990" wire:model="year" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
                    @error('year') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="brand" class="mb-1.5 block text-sm font-medium text-slate-700">Marque</label>
                    <input id="brand" type="text" wire:model="brand" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
                    @error('brand') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="model" class="mb-1.5 block text-sm font-medium text-slate-700">Modèle</label>
                    <input id="model" type="text" wire:model="model" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
                    @error('model') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="space-y-4">
            <legend class="text-sm font-semibold uppercase tracking-wide text-slate-400">Documents</legend>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="insurance_expires_on" class="mb-1.5 block text-sm font-medium text-slate-700">Assurance jusqu'au</label>
                    <input id="insurance_expires_on" type="date" wire:model="insurance_expires_on" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
                    @error('insurance_expires_on') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="inspection_expires_on" class="mb-1.5 block text-sm font-medium text-slate-700">Visite technique jusqu'au</label>
                    <input id="inspection_expires_on" type="date" wire:model="inspection_expires_on" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
                    @error('inspection_expires_on') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </fieldset>

        <div>
            <label for="vehicle-status" class="mb-1.5 block text-sm font-medium text-slate-700">État</label>
            <select id="vehicle-status" wire:model="status" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20 sm:max-w-xs">
                @foreach ($statuses as $vehicleStatus)
                    <option value="{{ $vehicleStatus->value }}">{{ $vehicleStatus->label() }}</option>
                @endforeach
            </select>
            @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="rounded-lg bg-[#2f6bff] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#2457d6]">Enregistrer</button>
            <a href="{{ route('vehicles') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600">Annuler</a>
        </div>
    </form>
</div>
