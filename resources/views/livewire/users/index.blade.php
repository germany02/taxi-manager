<div class="space-y-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Utilisateurs</h1>
            <p class="mt-1 text-sm text-slate-500">Comptes autorisés à se connecter, avec leur profil d'accès.</p>
        </div>
        <a href="{{ route('utilisateur.create') }}" class="inline-flex items-center justify-center rounded-lg bg-[#2f6bff] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#2457d6]">
            Ajouter un utilisateur
        </a>
    </div>

    @if (session('status'))
        <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif
    @error('account')
        <p class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p>
    @enderror

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid gap-3 md:grid-cols-[1fr_14rem_12rem_auto]">
            <div>
                <label for="search" class="mb-1.5 block text-sm font-medium text-slate-700">Recherche</label>
                <input id="search" type="search" wire:model.live.debounce.300ms="search" placeholder="Nom ou e-mail" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
            </div>
            <div>
                <label for="role" class="mb-1.5 block text-sm font-medium text-slate-700">Profil</label>
                <select id="role" wire:model.live="role" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
                    <option value="">Tous</option>
                    @foreach ($roles as $userRole)
                        <option value="{{ $userRole->value }}">{{ $userRole->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="active" class="mb-1.5 block text-sm font-medium text-slate-700">État</label>
                <select id="active" wire:model.live="active" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
                    <option value="">Tous</option>
                    <option value="1">Actif</option>
                    <option value="0">Désactivé</option>
                </select>
            </div>
            <div class="flex items-end">
                <button type="button" wire:click="resetFilters" class="w-full rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">Réinitialiser</button>
            </div>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-[860px] w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Nom</th>
                        <th class="px-4 py-3 font-medium">E-mail</th>
                        <th class="px-4 py-3 font-medium">Profil</th>
                        <th class="px-4 py-3 font-medium">État</th>
                        <th class="px-4 py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-900">{{ $user->name }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $user->email }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $user->role->label() }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-medium',
                                    'bg-emerald-50 text-emerald-700' => $user->is_active,
                                    'bg-slate-100 text-slate-600' => ! $user->is_active,
                                ])>{{ $user->is_active ? 'Actif' : 'Désactivé' }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <a href="{{ route('utilisateur.edit', $user) }}" class="font-medium text-[#2f6bff]">Modifier</a>
                                    @if ($user->is_active)
                                        <button type="button" wire:click="deactivate({{ $user->id }})" wire:confirm="Désactiver le compte de {{ $user->name }} ?" class="font-medium text-red-600">Désactiver</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">Aucun utilisateur ne correspond à ces critères.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $users->links() }}
</div>
