<div class="mx-auto max-w-2xl space-y-6">
    <div>
        <a href="{{ route('utilisateur') }}" class="text-sm font-medium text-[#2f6bff]">Retour à la liste</a>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">{{ $editing ? 'Modifier le compte' : 'Nouvel utilisateur' }}</h1>
        <p class="mt-1 text-sm text-slate-500">L'administrateur gère les comptes. Le gestionnaire suit l'exploitation. Le comptable suit les finances.</p>
    </div>

    <form wire:submit="save" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div>
            <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Nom</label>
            <input id="name" type="text" wire:model="name" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">E-mail</label>
            <input id="email" type="email" wire:model="email" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="role" class="mb-1.5 block text-sm font-medium text-slate-700">Profil</label>
            <select id="role" wire:model="role" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
                @foreach ($roles as $userRole)
                    <option value="{{ $userRole->value }}">{{ $userRole->label() }}</option>
                @endforeach
            </select>
            @error('role') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">{{ $editing ? 'Nouveau mot de passe' : 'Mot de passe' }}</label>
                <input id="password" type="password" wire:model="password" autocomplete="new-password" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
                @if ($editing)
                    <p class="mt-1 text-xs text-slate-500">Laissez vide pour conserver le mot de passe actuel.</p>
                @endif
                @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-700">Confirmation</label>
                <input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
            </div>
        </div>
        @if ($editing)
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-[#2f6bff] focus:ring-[#2f6bff]">
                Compte actif
            </label>
            @error('is_active') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        @endif
        <button type="submit" class="rounded-lg bg-[#163a6b] px-4 py-2.5 text-sm font-medium text-white">Enregistrer</button>
    </form>
</div>
