<div class="mx-auto max-w-3xl space-y-5">
    <div>
        <a href="{{ route('utilisateur') }}" class="text-sm font-medium text-[#14538C] hover:underline">Retour aux utilisateurs</a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">{{ $editing ? 'Modifier le compte' : 'Nouvel utilisateur' }}</h1>
        <p class="mt-1 text-sm text-slate-500">Le propriétaire crée l'accès de son comptable. Les accès chauffeurs s'activent depuis la fiche chauffeur.</p>
    </div>

    <form wire:submit="save" class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-5 py-3 text-center text-base font-semibold tracking-wide text-white">
            {{ $editing ? 'MODIFIER LE COMPTE' : 'SAISIE D’UN COMPTE UTILISATEUR' }}
        </div>

        <div class="space-y-6 p-5">
            <fieldset class="space-y-4">
                <legend class="text-sm font-semibold uppercase tracking-wide text-slate-500">Identité</legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Nom & Prénom</label>
                        <input id="name" type="text" wire:model="name" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">E-mail</label>
                        <input id="email" type="email" wire:model="email" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="role" class="mb-1.5 block text-sm font-medium text-slate-700">Profil</label>
                        <select id="role" wire:model.live="role" @disabled($usesAccessCode && $role === 'driver') class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                            @foreach ($roles as $userRole)
                                <option value="{{ $userRole->value }}">{{ $userRole->label() }}</option>
                            @endforeach
                        </select>
                        @error('role') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                @if ($canChooseOwner && in_array($role, ['driver', 'accountant', 'manager'], true))
                    <div>
                        <label for="owner_id" class="mb-1.5 block text-sm font-medium text-slate-700">Propriétaire</label>
                        <select id="owner_id" wire:model.live="owner_id" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                            <option value="">Choisir un propriétaire</option>
                            @foreach ($owners as $owner)
                                <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                            @endforeach
                        </select>
                        @error('owner_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                @endif
                @if ($role === 'accountant')
                    <div class="space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-sm font-medium text-slate-700">Droits du comptable</p>
                        <p class="text-xs text-slate-500">Par défaut, le comptable consulte uniquement les finances.</p>
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" wire:model="can_write_finance" class="rounded border-slate-300 text-[#163a6b] focus:ring-[#163a6b]">
                            Autoriser la saisie, la modification et la suppression des opérations financières
                        </label>
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" wire:model="can_manage_fleet" class="rounded border-slate-300 text-[#163a6b] focus:ring-[#163a6b]">
                            Autoriser la gestion des chauffeurs, véhicules et affectations
                        </label>
                    </div>
                @endif
            </fieldset>

            <fieldset class="space-y-4">
                <legend class="text-sm font-semibold uppercase tracking-wide text-slate-500">Accès</legend>
                @if ($generatesAccessCode)
                    <p class="rounded-xl bg-[#E7F3FF] px-4 py-3 text-sm text-[#14538C]">La plateforme générera automatiquement un code d'accès unique. Vous le communiquerez ensuite au comptable.</p>
                @elseif ($usesAccessCode)
                    <p class="text-sm text-slate-600">Ce compte se connecte avec son adresse e-mail et un code d'accès personnel.</p>
                    <button type="button" wire:click="resetAccessCode" wire:confirm="Générer un nouveau code d'accès ? L'ancien code ne fonctionnera plus." class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Réinitialiser le code d'accès
                    </button>
                @else
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">{{ $editing ? 'Nouveau mot de passe' : 'Mot de passe' }}</label>
                            <input id="password" type="password" wire:model="password" autocomplete="new-password" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                            @if ($editing)
                                <p class="mt-1 text-xs text-slate-500">Laissez vide pour conserver le mot de passe actuel.</p>
                            @endif
                            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-700">Confirmation</label>
                            <input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        </div>
                    </div>
                @endif
                @if ($editing)
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-[#163a6b] focus:ring-[#163a6b]">
                        Compte actif
                    </label>
                    @error('is_active') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                @endif
            </fieldset>

            <div class="flex flex-wrap justify-end gap-3">
                <a href="{{ route('utilisateur') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">Annuler</a>
                <button type="submit" class="rounded-lg bg-[#163a6b] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Enregistrer</button>
            </div>
        </div>
    </form>
</div>
