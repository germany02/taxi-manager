<div class="space-y-5">
    <div>
        <a href="{{ route('roles') }}" class="text-sm font-medium text-[#14538C] hover:underline">Retour aux rôles</a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">{{ $role->name }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $role->description ?: 'Aucune description.' }}</p>
    </div>

    <div class="grid gap-3 md:grid-cols-2">
        <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Utilisateurs</p>
            <p class="mt-2 text-2xl font-semibold text-[#092849]">{{ $role->users_count }}</p>
            <p class="mt-1 text-sm text-slate-500">Comptes associés à ce rôle</p>
        </article>
        <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Permissions</p>
            <p class="mt-2 text-2xl font-semibold text-[#14538C]">{{ $role->permissions->count() }}</p>
            <p class="mt-1 text-sm text-[#14538C]/80">Actions autorisées</p>
        </article>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
            PERMISSIONS DU RÔLE
        </div>
        <ul class="divide-y divide-slate-100">
            @forelse ($role->permissions as $permission)
                <li class="px-4 py-3 text-sm text-slate-700">{{ $permission->actionLabel() }} — {{ $permission->name }}</li>
            @empty
                <li class="px-4 py-8 text-center text-sm text-slate-500">Aucune permission n'est associée à ce rôle.</li>
            @endforelse
        </ul>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
            UTILISATEURS ASSOCIÉS
        </div>
        @if ($identitiesHidden)
            <p class="px-4 py-8 text-center text-sm text-slate-500">
                {{ $role->users_count }} compte{{ $role->users_count > 1 ? 's' : '' }} associé{{ $role->users_count > 1 ? 's' : '' }}.
                Les identités des collaborateurs restent dans l'espace de chaque propriétaire.
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] border-collapse text-sm">
                    <thead>
                        <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                            <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Nom</th>
                            <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">E-mail</th>
                            <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">État</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($visibleUsers as $user)
                            <tr>
                                <td class="border border-[#B7B7B7] px-2.5 py-2.5 font-medium text-slate-800">{{ $user->name }}</td>
                                <td class="border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">{{ $user->email }}</td>
                                <td class="border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">{{ $user->is_active ? 'Actif' : 'Désactivé' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="border border-[#B7B7B7] px-4 py-10 text-center text-slate-500">Aucun utilisateur n'est associé à ce rôle.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
