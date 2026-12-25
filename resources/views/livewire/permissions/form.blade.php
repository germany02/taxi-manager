<div class="mx-auto max-w-3xl space-y-5">
    <div>
        <a href="{{ route('permissions') }}" class="text-sm font-medium text-[#14538C] hover:underline">Retour aux permissions</a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">{{ $editing ? 'Modifier la permission' : 'Nouvelle permission' }}</h1>
        <p class="mt-1 text-sm text-slate-500">Précisez la rubrique et l'action autorisée : consulter, ajouter, modifier ou supprimer.</p>
    </div>

    <form wire:submit="save" data-confirm="{{ $editing ? 'Enregistrer les modifications de cette permission ?' : 'Enregistrer cette nouvelle permission ?' }}" data-confirm-title="{{ $editing ? 'Modification' : 'Ajout' }}" data-confirm-accept="Enregistrer" class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-5 py-3 text-center text-base font-semibold tracking-wide text-white">
            {{ $editing ? 'MODIFIER LA PERMISSION' : 'SAISIE D’UNE PERMISSION' }}
        </div>

        <div class="space-y-6 p-5">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Nom</label>
                    <input id="name" type="text" wire:model="name" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">Description</label>
                    <input id="description" type="text" wire:model="description" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="module" class="mb-1.5 block text-sm font-medium text-slate-700">Rubrique</label>
                    <input id="module" type="text" wire:model="module" @disabled($locked) class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C] disabled:bg-slate-50">
                    @error('module') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="action" class="mb-1.5 block text-sm font-medium text-slate-700">Action</label>
                    <select id="action" wire:model="action" @disabled($locked) class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#14538C] disabled:bg-slate-50">
                        <option value="view">Consulter</option>
                        <option value="create">Ajouter</option>
                        <option value="update">Modifier</option>
                        <option value="delete">Supprimer</option>
                    </select>
                    @error('action') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            @if ($locked)
                <p class="rounded-xl bg-[#E7F3FF] px-4 py-3 text-sm text-[#14538C]">La rubrique et l'action d'une permission système restent inchangées. Le nom et la description peuvent être précisés.</p>
            @endif

            <div class="flex flex-wrap justify-end gap-3">
                <a href="{{ route('permissions') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">Annuler</a>
                <button type="submit" class="rounded-lg bg-[#163a6b] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Enregistrer</button>
            </div>
        </div>
    </form>
</div>
