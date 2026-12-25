<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Rôles</h1>
            <p class="mt-1 text-sm text-slate-500">Créez les rôles de la plateforme, puis attribuez-les aux comptes.</p>
        </div>
        <a href="{{ route('roles.create') }}" class="rounded-lg bg-[#163a6b] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Ajouter un rôle</a>
    </div>

    @if (session('status'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif
    @error('role')
        <p class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p>
    @enderror

    <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
            SUIVI DES RÔLES
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Rôle</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Description</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Permissions</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Utilisateurs</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($roles as $role)
                        <tr class="bg-white">
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5 font-medium text-slate-800">
                                {{ $role->name }}
                                @if ($role->is_system)
                                    <span class="ml-2 rounded-full bg-[#E7F3FF] px-2 py-0.5 text-xs font-medium text-[#14538C]">Système</span>
                                @endif
                            </td>
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">{{ $role->description ?: '—' }}</td>
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">{{ $role->permissions_count }}</td>
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">{{ $role->users_count }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-right">
                                <div class="flex flex-nowrap justify-end gap-3">
                                    <a href="{{ route('roles.show', $role) }}" class="font-medium text-[#14538C] hover:underline">Utilisateurs</a>
                                    <a href="{{ route('roles.edit', $role) }}" class="font-medium text-[#14538C] hover:underline">Modifier</a>
                                    @unless ($role->is_system)
                                        <button type="button" wire:click="delete({{ $role->id }})" data-confirm="Supprimer le rôle {{ $role->name }} ?" data-confirm-title="Suppression" data-confirm-accept="Supprimer" data-confirm-tone="danger" class="font-medium text-[#9E1B1B] hover:underline">Supprimer</button>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="border border-[#B7B7B7] px-4 py-10 text-center text-slate-500">Aucun rôle n'est encore enregistré.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
