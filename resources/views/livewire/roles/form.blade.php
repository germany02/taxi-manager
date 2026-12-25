<div class="mx-auto max-w-4xl space-y-5">
    <div>
        <a href="{{ route('roles') }}" class="text-sm font-medium text-[#14538C] hover:underline">Retour aux rôles</a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">{{ $editing ? 'Modifier le rôle' : 'Nouveau rôle' }}</h1>
        <p class="mt-1 text-sm text-slate-500">Le nom, la description et les permissions associées à ce rôle.</p>
    </div>

    <form wire:submit="save" data-confirm="{{ $editing ? 'Enregistrer les modifications de ce rôle ?' : 'Enregistrer ce nouveau rôle ?' }}" data-confirm-title="{{ $editing ? 'Modification' : 'Ajout' }}" data-confirm-accept="Enregistrer" class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-5 py-3 text-center text-base font-semibold tracking-wide text-white">
            {{ $editing ? 'MODIFIER LE RÔLE' : 'SAISIE D’UN RÔLE' }}
        </div>

        <div class="space-y-6 p-5">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Nom</label>
                    <input id="name" type="text" wire:model="name" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">Description</label>
                    <input id="description" type="text" wire:model="description" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <fieldset class="space-y-4">
                <legend class="text-sm font-semibold uppercase tracking-wide text-slate-500">Permissions</legend>
                @if ($locked)
                    <p class="rounded-xl bg-[#E7F3FF] px-4 py-3 text-sm text-[#14538C]">Les permissions de ce rôle système sont protégées afin de préserver la confidentialité des espaces.</p>
                @endif
                @foreach ($permissions as $module => $modulePermissions)
                    <div class="rounded-xl border border-slate-200 p-4">
                        <p class="text-sm font-medium text-slate-700">{{ $modulePermissions->first()->moduleLabel() }}</p>
                        <div class="mt-3 grid gap-2 sm:grid-cols-2">
                            @foreach ($modulePermissions as $permission)
                                <label class="flex items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" value="{{ $permission->id }}" wire:model="permissionIds" @disabled($locked) class="rounded border-slate-300 text-[#163a6b] focus:ring-[#163a6b]">
                                    {{ $permission->actionLabel() }} — {{ $permission->name }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </fieldset>

            <div class="flex flex-wrap justify-end gap-3">
                <a href="{{ route('roles') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">Annuler</a>
                <button type="submit" class="rounded-lg bg-[#163a6b] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Enregistrer</button>
            </div>
        </div>
    </form>
</div>
