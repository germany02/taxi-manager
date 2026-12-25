<div class="mx-auto max-w-3xl space-y-5">
    <div>
        <a href="{{ route('drivers') }}" class="text-sm font-medium text-[#14538C] hover:underline">Retour aux chauffeurs</a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">{{ $editing ? 'Modifier la fiche' : 'Nouvelle fiche chauffeur' }}</h1>
        <p class="mt-1 text-sm text-slate-500">Identité, coordonnées, permis et statut du chauffeur.</p>
    </div>

    <form wire:submit="save" data-confirm="{{ $editing ? 'Enregistrer les modifications de cette fiche chauffeur ?' : 'Enregistrer cette nouvelle fiche chauffeur ?' }}" data-confirm-title="{{ $editing ? 'Modification' : 'Ajout' }}" data-confirm-accept="Enregistrer" class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-5 py-3 text-center text-base font-semibold tracking-wide text-white">
            {{ $editing ? 'MODIFIER LA FICHE CHAUFFEUR' : 'SAISIE D’UNE FICHE CHAUFFEUR' }}
        </div>

        <div class="space-y-6 p-5">
            @if ($canChooseOwner)
                <div>
                    <label for="owner_id" class="mb-1.5 block text-sm font-medium text-slate-700">Propriétaire</label>
                    <select id="owner_id" wire:model="owner_id" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        <option value="">Parc administrateur</option>
                        @foreach ($owners as $owner)
                            <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                        @endforeach
                    </select>
                    @error('owner_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            @endif

            <fieldset class="space-y-4">
                <legend class="text-sm font-semibold uppercase tracking-wide text-slate-500">Identité</legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="last_name" class="mb-1.5 block text-sm font-medium text-slate-700">Nom</label>
                        <input id="last_name" type="text" wire:model="last_name" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        @error('last_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="first_name" class="mb-1.5 block text-sm font-medium text-slate-700">Prénom</label>
                        <input id="first_name" type="text" wire:model="first_name" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        @error('first_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </fieldset>

            <fieldset class="space-y-4">
                <legend class="text-sm font-semibold uppercase tracking-wide text-slate-500">Coordonnées</legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="phone" class="mb-1.5 block text-sm font-medium text-slate-700">Téléphone</label>
                        <input id="phone" type="text" wire:model="phone" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">E-mail</label>
                        <p class="mb-1.5 text-xs text-slate-500">Nécessaire pour activer plus tard l'accès du chauffeur.</p>
                        <input id="email" type="email" wire:model="email" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </fieldset>

            <fieldset class="space-y-4">
                <legend class="text-sm font-semibold uppercase tracking-wide text-slate-500">Adresse</legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="address" class="mb-1.5 block text-sm font-medium text-slate-700">Adresse</label>
                        <input id="address" type="text" wire:model="address" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        @error('address') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="city" class="mb-1.5 block text-sm font-medium text-slate-700">Ville ou quartier</label>
                        <input id="city" type="text" wire:model="city" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        @error('city') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </fieldset>

            <fieldset class="space-y-4">
                <legend class="text-sm font-semibold uppercase tracking-wide text-slate-500">Permis</legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="license_number" class="mb-1.5 block text-sm font-medium text-slate-700">Numéro</label>
                        <input id="license_number" type="text" wire:model="license_number" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        @error('license_number') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="license_category" class="mb-1.5 block text-sm font-medium text-slate-700">Catégorie</label>
                        <input id="license_category" type="text" wire:model="license_category" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        @error('license_category') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="license_issued_on" class="mb-1.5 block text-sm font-medium text-slate-700">Délivré le</label>
                        <input id="license_issued_on" type="date" wire:model="license_issued_on" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        @error('license_issued_on') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="license_expires_on" class="mb-1.5 block text-sm font-medium text-slate-700">Expire le</label>
                        <input id="license_expires_on" type="date" wire:model="license_expires_on" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        @error('license_expires_on') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </fieldset>

            <div>
                <label for="driver-status" class="mb-1.5 block text-sm font-medium text-slate-700">Statut</label>
                <select id="driver-status" wire:model="status" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#14538C] sm:max-w-xs">
                    @foreach ($statuses as $driverStatus)
                        <option value="{{ $driverStatus->value }}">{{ $driverStatus->label() }}</option>
                    @endforeach
                </select>
                @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex flex-wrap justify-end gap-3">
                <a href="{{ route('drivers') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">Annuler</a>
                <button type="submit" class="rounded-lg bg-[#163a6b] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Enregistrer</button>
            </div>
        </div>
    </form>
</div>
