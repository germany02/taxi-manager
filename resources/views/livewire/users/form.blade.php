<div class="mx-auto max-w-3xl space-y-5">
    <div>
        <a href="{{ route('utilisateur') }}" class="text-sm font-medium text-[#14538C] hover:underline">Retour aux utilisateurs</a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">{{ $editing ? 'Modifier le compte' : 'Nouvel utilisateur' }}</h1>
        <p class="mt-1 text-sm text-slate-500">L'administrateur gère les comptes. Le gestionnaire suit l'exploitation. Le comptable suit les finances.</p>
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
                </div>
                <div>
                    <label for="role" class="mb-1.5 block text-sm font-medium text-slate-700">Profil</label>
                    <select id="role" wire:model="role" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#14538C] sm:max-w-xs">
                        @foreach ($roles as $userRole)
                            <option value="{{ $userRole->value }}">{{ $userRole->label() }}</option>
                        @endforeach
                    </select>
                    @error('role') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </fieldset>

            <fieldset class="space-y-4">
                <legend class="text-sm font-semibold uppercase tracking-wide text-slate-500">Accès</legend>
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
