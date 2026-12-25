<div class="mx-auto max-w-3xl space-y-5">
    <div>
        <a href="{{ route('finance.remittances') }}" class="text-sm font-medium text-[#14538C] hover:underline">Retour aux versements</a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">{{ $editing ? 'Modifier le versement' : 'Nouveau versement' }}</h1>
        <p class="mt-1 text-sm text-slate-500">Le montant attendu est {{ \App\Services\RevenueSplit::ownerPercent() }} % de la recette du jour. Saisissez uniquement la somme réellement remise.</p>
    </div>

    <form wire:submit="save" data-confirm="{{ $editing ? 'Enregistrer les modifications de ce versement ?' : 'Enregistrer ce versement ?' }}" data-confirm-title="Saisie financière" data-confirm-accept="Enregistrer" class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-5 py-3 text-center text-base font-semibold tracking-wide text-white">
            {{ $editing ? 'MODIFIER LE VERSEMENT' : 'SAISIE D’UN VERSEMENT' }}
        </div>

        <div class="space-y-5 p-5">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="driver_id" class="mb-1.5 block text-sm font-medium text-slate-700">Chauffeur</label>
                    <select id="driver_id" wire:model.live="driver_id" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        <option value="">Choisir un chauffeur</option>
                        @foreach ($drivers as $driver)
                            <option value="{{ $driver->id }}">{{ $driver->fullName() }}</option>
                        @endforeach
                    </select>
                    @error('driver_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <p class="mb-1.5 block text-sm font-medium text-slate-700">Véhicule affecté</p>
                    <p class="rounded-lg border border-[#B7D4F0] bg-[#E7F3FF] px-3 py-2.5 text-sm font-medium text-[#14538C]">{{ $vehicleLabel }}</p>
                    @error('vehicle_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="remitted_on" class="mb-1.5 block text-sm font-medium text-slate-700">Date</label>
                    <input id="remitted_on" type="date" wire:model.live="remitted_on" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    @error('remitted_on') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="amount" class="mb-1.5 block text-sm font-medium text-slate-700">Montant versé (FCFA)</label>
                    <input id="amount" type="number" min="0" step="0.01" wire:model="amount" class="w-full rounded-lg border border-[#B7E0C4] bg-[#E5F7E9] px-3 py-2.5 text-sm font-semibold text-[#1F7A45] outline-none focus:border-[#1F7A45]">
                    @error('amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            @if ($due !== null)
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <article class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Recette du jour</p>
                        <p class="mt-1 text-lg font-semibold text-slate-900">{{ $receiptAmount !== null ? \App\Services\RevenueSplit::money($receiptAmount) : '—' }}</p>
                    </article>
                    <article class="rounded-xl border border-[#B7D4F0] bg-[#E7F3FF] px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">À verser {{ \App\Services\RevenueSplit::ownerPercent() }} %</p>
                        <p class="mt-1 text-lg font-semibold text-[#14538C]">{{ \App\Services\RevenueSplit::money($due) }}</p>
                    </article>
                    <article class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Déjà versé</p>
                        <p class="mt-1 text-lg font-semibold text-slate-900">{{ \App\Services\RevenueSplit::money($paid ?? 0) }}</p>
                    </article>
                    <article class="rounded-xl border border-[#B7E0C4] bg-[#E5F7E9] px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-[#1F7A45]">Reste</p>
                        <p class="mt-1 text-lg font-semibold text-[#1F7A45]">{{ \App\Services\RevenueSplit::money($remaining ?? 0) }}</p>
                    </article>
                </div>
                @if ($receiptAmount === null)
                    <p class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">Aucune recette n’est encore saisie pour ce chauffeur à cette date. Le montant attendu reste à 0 jusqu’à la saisie journalière.</p>
                @endif
            @endif

            <div>
                <label for="label" class="mb-1.5 block text-sm font-medium text-slate-700">Note</label>
                <input id="label" type="text" wire:model="label" placeholder="Versement du jour, complément…" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                @error('label') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-[#163a6b] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Enregistrer</button>
            </div>
        </div>
    </form>
</div>
