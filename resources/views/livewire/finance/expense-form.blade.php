<div class="mx-auto max-w-3xl space-y-5">
    <div>
        <a href="{{ route('finance.expenses') }}" class="text-sm font-medium text-[#14538C] hover:underline">Retour aux dépenses</a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">{{ $editing ? 'Modifier la dépense' : 'Nouvelle dépense' }}</h1>
        <p class="mt-1 text-sm text-slate-500">Les dépenses du propriétaire sont déduites automatiquement de sa part de {{ \App\Services\RevenueSplit::ownerPercent() }} %.</p>
    </div>

    <form wire:submit="save" data-confirm="{{ $editing ? 'Enregistrer les modifications de cette dépense ?' : 'Enregistrer cette dépense ?' }}" data-confirm-title="Saisie financière" data-confirm-accept="Enregistrer" class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-5 py-3 text-center text-base font-semibold tracking-wide text-white">
            {{ $editing ? 'MODIFIER LA DÉPENSE' : 'SAISIE D’UNE DÉPENSE' }}
        </div>

        <div class="space-y-5 p-5">
            <div>
                <p class="mb-2 text-sm font-medium text-slate-700">Catégorie</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($categories as $item)
                        <button
                            type="button"
                            wire:click="chooseCategory('{{ $item->value }}')"
                            @class([
                                'rounded-xl border px-3 py-3 text-left text-sm transition',
                                'border-[#14538C] bg-[#E7F3FF] text-[#092849]' => $category === $item->value,
                                'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $category !== $item->value,
                            ])
                        >
                            <span class="block font-semibold">{{ $item->label() }}</span>
                            <span class="mt-0.5 block text-xs text-slate-500">À la charge du propriétaire</span>
                        </button>
                    @endforeach
                </div>
                @error('category') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="vehicle_id" class="mb-1.5 block text-sm font-medium text-slate-700">Véhicule</label>
                    <select id="vehicle_id" wire:model="vehicle_id" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        <option value="">Choisir un véhicule</option>
                        @foreach ($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}">{{ $vehicle->name() }} · {{ $vehicle->plate }}</option>
                        @endforeach
                    </select>
                    @error('vehicle_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="spent_on" class="mb-1.5 block text-sm font-medium text-slate-700">Date</label>
                    <input id="spent_on" type="date" wire:model="spent_on" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    @error('spent_on') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="amount" class="mb-1.5 block text-sm font-medium text-slate-700">Montant (FCFA)</label>
                    <input id="amount" type="number" min="0" step="0.01" wire:model="amount" class="w-full rounded-lg border border-[#F0C9C9] bg-[#FDECEC] px-3 py-2.5 text-sm font-semibold text-[#9E1B1B] outline-none focus:border-[#9E1B1B]">
                    @error('amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="label" class="mb-1.5 block text-sm font-medium text-slate-700">Motif / détail</label>
                    <input id="label" type="text" wire:model="label" placeholder="Achat pneu, garage…" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    @error('label') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <p class="rounded-xl bg-[#FDECEC] px-4 py-3 text-sm text-[#9E1B1B]">Cette dépense est entièrement à la charge du propriétaire. Elle réduit sa part nette et ne touche pas les {{ \App\Services\RevenueSplit::driverPercent() }} % du chauffeur.</p>

            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-[#163a6b] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Enregistrer</button>
            </div>
        </div>
    </form>
</div>
