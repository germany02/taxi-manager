<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Permissions</h1>
            <p class="mt-1 text-sm text-slate-500">Définissez les actions autorisées, puis associez-les à un rôle.</p>
        </div>
        <a href="{{ route('permissions.create') }}" class="rounded-lg bg-[#163a6b] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Ajouter une permission</a>
    </div>

    @if (session('status'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif
    @error('permission')
        <p class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p>
    @enderror

    <form wire:submit="assign" data-confirm="Enregistrer les permissions associées à ce rôle ?" data-confirm-title="Modification" data-confirm-accept="Enregistrer" class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
            ASSOCIER DES PERMISSIONS À UN RÔLE
        </div>
        <div class="space-y-4 p-5">
            <div>
                <label for="roleId" class="mb-1.5 block text-sm font-medium text-slate-700">Rôle</label>
                <select id="roleId" wire:model.live="roleId" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#14538C] md:max-w-md">
                    <option value="">Choisir un rôle</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                    @endforeach
                </select>
                @error('roleId') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            @if ($roleId !== '')
                @if ($locked)
                    <p class="rounded-xl bg-[#E7F3FF] px-4 py-3 text-sm text-[#14538C]">Les permissions de ce rôle système sont protégées.</p>
                @endif
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($permissions as $permission)
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" value="{{ $permission->id }}" wire:model="permissionIds" @disabled($locked) class="rounded border-slate-300 text-[#163a6b] focus:ring-[#163a6b]">
                            {{ $permission->actionLabel() }} — {{ $permission->name }}
                        </label>
                    @endforeach
                </div>
                @unless ($locked)
                    <div class="flex justify-end">
                        <button type="submit" class="rounded-lg bg-[#163a6b] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Enregistrer les permissions</button>
                    </div>
                @endunless
            @endif
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
            SUIVI DES PERMISSIONS
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Permission</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Rubrique</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Action</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Rôles</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($permissions as $permission)
                        <tr class="bg-white">
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5 font-medium text-slate-800">
                                {{ $permission->name }}
                                @if ($permission->is_system)
                                    <span class="ml-2 rounded-full bg-[#E7F3FF] px-2 py-0.5 text-xs font-medium text-[#14538C]">Système</span>
                                @endif
                            </td>
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">{{ $permission->moduleLabel() }}</td>
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">{{ $permission->actionLabel() }}</td>
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">{{ $permission->roles_count }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-right">
                                <div class="flex flex-nowrap justify-end gap-3">
                                    <a href="{{ route('permissions.edit', $permission) }}" class="font-medium text-[#14538C] hover:underline">Modifier</a>
                                    @unless ($permission->is_system)
                                        <button type="button" wire:click="delete({{ $permission->id }})" data-confirm="Supprimer la permission {{ $permission->name }} ?" data-confirm-title="Suppression" data-confirm-accept="Supprimer" data-confirm-tone="danger" class="font-medium text-[#9E1B1B] hover:underline">Supprimer</button>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="border border-[#B7B7B7] px-4 py-10 text-center text-slate-500">Aucune permission n'est encore enregistrée.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
