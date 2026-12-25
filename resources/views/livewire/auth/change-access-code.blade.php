<div class="mx-auto max-w-xl space-y-5">
    <div>
        <h1 class="text-2xl font-semibold text-slate-900">Changer mon code d'accès</h1>
        <p class="mt-1 text-sm text-slate-500">
            @if (auth()->user()?->must_change_password)
                Pour des raisons de sécurité, vous devez remplacer le code communiqué par votre propriétaire avant d'ouvrir votre espace.
            @else
                Choisissez un nouveau code personnel. Il restera confidentiel.
            @endif
        </p>
    </div>

    <form wire:submit="save" data-confirm="Enregistrer votre nouveau code d'accès ?" data-confirm-title="Modification" data-confirm-accept="Enregistrer" class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-5 py-3 text-center text-base font-semibold tracking-wide text-white">CODE D'ACCÈS</div>
        <div class="space-y-4 p-5">
            <div>
                <label for="current_code" class="mb-1.5 block text-sm font-medium text-slate-700">Code actuel</label>
                <input id="current_code" type="password" wire:model="current_code" autocomplete="current-password" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                @error('current_code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Nouveau code</label>
                <input id="password" type="password" wire:model="password" autocomplete="new-password" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-700">Confirmation</label>
                <input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
            </div>
            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-[#163a6b] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Enregistrer le nouveau code</button>
            </div>
        </div>
    </form>
</div>
