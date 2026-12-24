<div class="grid min-h-screen lg:grid-cols-2">
    <aside class="hidden flex-col justify-between bg-[#163a6b] px-12 py-10 text-white lg:flex">
        <div>
            <div class="flex items-center gap-4">
                <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white">
                    <x-acpe-logo class="h-12 w-12" />
                </span>
                <div>
                    <p class="text-2xl font-bold tracking-tight">Taxi Manager</p>
                    <p class="text-sm text-blue-100">Germany Group</p>
                </div>
            </div>

            <div class="mt-16 max-w-md">
                <h1 class="text-3xl font-semibold leading-tight">Gestion des chauffeurs de taxi</h1>
                <p class="mt-4 text-base leading-7 text-blue-100">
                    Suivi, contrôle et gestion des chauffeurs, des véhicules et de l'activité.
                </p>
            </div>
        </div>

        <p class="text-sm text-blue-100">GERM, Ensemble, construisons plus grand</p>
    </aside>

    <main class="flex items-center justify-center px-4 py-10 sm:px-6">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div class="mb-6 flex items-center gap-3 lg:hidden">
                <x-acpe-logo class="h-12 w-12" />
                <div>
                    <p class="text-lg font-bold text-[#1d4ed8]">GERM</p>
                    <p class="text-xs text-slate-500">Ensemble, construisons plus grand</p>
                </div>
            </div>

            <h2 class="text-2xl font-semibold text-slate-900">Connexion</h2>
            <p class="mt-2 text-sm text-slate-500">Saisissez votre adresse e-mail et votre mot de passe ou code d'accès.</p>

            <form wire:submit="authenticate" class="mt-8 space-y-5">
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Adresse e-mail</label>
                    <input
                        id="email"
                        type="email"
                        wire:model="email"
                        autocomplete="username"
                        autofocus
                        class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none transition focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20"
                    >
                    @error('email')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Mot de passe ou code d'accès</label>
                    <input
                        id="password"
                        type="password"
                        wire:model="password"
                        autocomplete="current-password"
                        class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none transition focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20"
                    >
                    @error('password')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" wire:model="remember" class="rounded border-slate-300 text-[#2f6bff] focus:ring-[#2f6bff]">
                    Se souvenir de moi
                </label>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="w-full rounded-lg bg-[#2f6bff] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#2457d6] disabled:cursor-wait disabled:opacity-70"
                >
                    <span wire:loading.remove>Se connecter</span>
                    <span wire:loading>Connexion...</span>
                </button>
            </form>
        </div>
    </main>
</div>
