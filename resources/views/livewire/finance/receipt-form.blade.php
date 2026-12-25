<div class="mx-auto max-w-3xl space-y-5">
    <div>
        <a href="{{ route('finance.receipts.show', $receiptId) }}" class="text-sm font-medium text-[#14538C] hover:underline">Retour à la recette</a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">Modifier la recette</h1>
        <p class="mt-1 text-sm text-slate-500">La recette se répartit automatiquement : {{ \App\Services\RevenueSplit::driverPercent() }} % chauffeur, {{ \App\Services\RevenueSplit::ownerPercent() }} % propriétaire.</p>
    </div>

    <form wire:submit="save" data-confirm="Enregistrer les modifications de cette recette ?" data-confirm-title="Saisie financière" data-confirm-accept="Enregistrer" class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-5 py-3 text-center text-base font-semibold tracking-wide text-white">
            MODIFIER LA RECETTE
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
                    <label for="received_on" class="mb-1.5 block text-sm font-medium text-slate-700">Date</label>
                    <input id="received_on" type="date" wire:model.live="received_on" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    @error('received_on') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="amount" class="mb-1.5 block text-sm font-medium text-slate-700">Montant de la recette (FCFA)</label>
                    <input id="amount" type="number" min="0" step="0.01" wire:model.live="amount" class="w-full rounded-lg border border-[#B7D4F0] bg-[#E7F3FF] px-3 py-2.5 text-sm font-semibold text-[#215967] outline-none focus:border-[#14538C]">
                    @error('amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            @if ($split)
                <div class="grid gap-3 sm:grid-cols-2">
                    <article class="rounded-xl border border-[#E6D7A2] bg-[#FFF2CC] px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-[#7A5B00]">Chauffeur {{ \App\Services\RevenueSplit::driverPercent() }} %</p>
                        <p class="mt-1 text-lg font-semibold text-[#7A5B00]">{{ \App\Services\RevenueSplit::money($split['driver']) }}</p>
                    </article>
                    <article class="rounded-xl border border-[#B7D4F0] bg-[#E7F3FF] px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Propriétaire {{ \App\Services\RevenueSplit::ownerPercent() }} %</p>
                        <p class="mt-1 text-lg font-semibold text-[#14538C]">{{ \App\Services\RevenueSplit::money($split['owner']) }}</p>
                    </article>
                </div>
            @endif

            <div>
                <label for="label" class="mb-1.5 block text-sm font-medium text-slate-700">Note</label>
                <input id="label" type="text" wire:model="label" placeholder="Recette du jour, complément…" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                @error('label') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="rounded-xl border border-slate-200 p-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-sm font-semibold text-slate-900">Paiements encaissés</h2>
                    <button type="button" wire:click="addPayment" class="text-sm font-medium text-[#14538C] hover:underline">Ajouter un paiement</button>
                </div>
                @error('payments') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                <div class="mt-3 space-y-3">
                    @foreach ($payments as $index => $payment)
                        <div class="grid gap-3 sm:grid-cols-[1fr_10rem_auto]">
                            <select wire:model="payments.{{ $index }}.method" class="rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                                @foreach ($methods as $method)
                                    <option value="{{ $method->value }}">{{ $method->label() }}</option>
                                @endforeach
                            </select>
                            <input type="number" min="0" step="0.01" wire:model="payments.{{ $index }}.amount" placeholder="Montant" class="rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                            <button type="button" wire:click="removePayment({{ $index }})" data-confirm="Retirer ce paiement de la recette ?" data-confirm-title="Suppression" data-confirm-accept="Retirer" data-confirm-tone="danger" class="text-sm font-medium text-[#9E1B1B] hover:underline">Retirer</button>
                        </div>
                        @error('payments.'.$index.'.amount') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    @endforeach
                    @if ($payments === [])
                        <p class="text-sm text-slate-500">Aucun paiement : la recette peut rester enregistrée avant l’encaissement.</p>
                    @endif
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-[#163a6b] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Enregistrer</button>
            </div>
        </div>
    </form>
</div>
