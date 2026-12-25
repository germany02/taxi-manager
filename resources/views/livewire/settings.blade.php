<div class="space-y-5">
    <div>
        <h1 class="text-2xl font-semibold text-slate-900">Paramètres</h1>
        <p class="mt-1 text-sm text-slate-500">Compte, sécurité et règles de votre espace Taxi Manager.</p>
    </div>

    @if (session('status'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Compte</p>
            <p class="mt-2 text-lg font-semibold text-[#092849]">{{ $user->name }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ $user->roleLabel() }}</p>
        </article>
        <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Devise</p>
            <p class="mt-2 text-lg font-semibold text-[#14538C]">{{ $currency }}</p>
            <p class="mt-1 text-sm text-[#14538C]/80">Montants de l'activité</p>
        </article>
        @if ($canManageSpace)
            <article class="rounded-2xl border border-[#E6D7A2] bg-[#FFF2CC] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#7A5B00]">Part chauffeur</p>
                <p class="mt-2 text-lg font-semibold text-[#7A5B00]">{{ $driver_share_percent }} %</p>
                <p class="mt-1 text-sm text-[#7A5B00]/80">Conservée sur chaque recette</p>
            </article>
            <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Part propriétaire</p>
                <p class="mt-2 text-lg font-semibold text-[#14538C]">{{ $ownerShare }} %</p>
                <p class="mt-1 text-sm text-[#14538C]/80">À verser par le chauffeur</p>
            </article>
        @else
            <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Accès</p>
                <p class="mt-2 text-lg font-semibold text-[#092849]">{{ $usesAccessCode ? 'Code personnel' : 'Mot de passe' }}</p>
                <p class="mt-1 text-sm text-slate-500">Connexion à la plateforme</p>
            </article>
            <article class="rounded-2xl border border-[#B7E0C4] bg-[#E5F7E9] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#1F7A45]">Espace</p>
                <p class="mt-2 text-lg font-semibold text-[#1F7A45]">Consultation</p>
                <p class="mt-1 text-sm text-[#1F7A45]/80">Les règles restent gérées par le propriétaire</p>
            </article>
        @endif
    </div>

    <form wire:submit="saveAccount" data-confirm="Enregistrer les modifications de votre compte ?" data-confirm-title="Modification" data-confirm-accept="Enregistrer" class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-5 py-3 text-center text-base font-semibold tracking-wide text-white">MON COMPTE</div>
        <div class="space-y-4 p-5">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Nom</label>
                    <input id="name" type="text" wire:model="name" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">E-mail</label>
                    <input id="email" type="email" wire:model="email" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-[#163a6b] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Enregistrer le compte</button>
            </div>
        </div>
    </form>

    @if ($usesAccessCode)
        <section class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
            <div class="bg-[#092849] px-5 py-3 text-center text-base font-semibold tracking-wide text-white">CODE D'ACCÈS</div>
            <div class="space-y-3 p-5">
                <p class="text-sm text-slate-600">Votre connexion utilise un code d'accès personnel. Vous pouvez le modifier à tout moment.</p>
                <a href="{{ route('access.change') }}" class="inline-flex rounded-lg bg-[#163a6b] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Changer mon code</a>
            </div>
        </section>
    @else
        <form wire:submit="savePassword" data-confirm="Modifier votre mot de passe ?" data-confirm-title="Modification" data-confirm-accept="Modifier" class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
            <div class="bg-[#092849] px-5 py-3 text-center text-base font-semibold tracking-wide text-white">MOT DE PASSE</div>
            <div class="space-y-4 p-5">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="current_password" class="mb-1.5 block text-sm font-medium text-slate-700">Mot de passe actuel</label>
                        <input id="current_password" type="password" wire:model="current_password" autocomplete="current-password" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        @error('current_password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Nouveau mot de passe</label>
                        <input id="password" type="password" wire:model="password" autocomplete="new-password" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                        @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-700">Confirmation</label>
                        <input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="rounded-lg bg-[#163a6b] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Modifier le mot de passe</button>
                </div>
            </div>
        </form>
    @endif

    @if ($canManageSpace)
        <form wire:submit="saveSpace" data-confirm="Enregistrer les règles de votre espace ?" data-confirm-title="Modification" data-confirm-accept="Enregistrer" class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
            <div class="bg-[#092849] px-5 py-3 text-center text-base font-semibold tracking-wide text-white">RÈGLES DE L'ESPACE</div>
            <div class="space-y-6 p-5">
                <fieldset class="space-y-4">
                    <legend class="text-sm font-semibold uppercase tracking-wide text-slate-500">Répartition des recettes</legend>
                    <p class="text-sm text-slate-500">La part du propriétaire est le complément de la part du chauffeur. Les nouvelles recettes utilisent ces pourcentages.</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="driver_share_percent" class="mb-1.5 block text-sm font-medium text-slate-700">Part du chauffeur (%)</label>
                            <input id="driver_share_percent" type="number" min="0" max="100" wire:model.live="driver_share_percent" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                            @error('driver_share_percent') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <p class="mb-1.5 block text-sm font-medium text-slate-700">Part du propriétaire (%)</p>
                            <p class="rounded-lg border border-[#B7D4F0] bg-[#E7F3FF] px-3 py-2.5 text-sm font-semibold text-[#14538C]">{{ $ownerShare }} %</p>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="space-y-4">
                    <legend class="text-sm font-semibold uppercase tracking-wide text-slate-500">Alertes d'échéance</legend>
                    <p class="text-sm text-slate-500">Le tableau de bord, la cloche et les e-mails signalent les documents déjà échus et ceux qui arrivent à échéance dans ce délai.</p>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="insurance_alert_days" class="mb-1.5 block text-sm font-medium text-slate-700">Assurance (jours)</label>
                            <input id="insurance_alert_days" type="number" min="1" max="365" wire:model="insurance_alert_days" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                            @error('insurance_alert_days') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="inspection_alert_days" class="mb-1.5 block text-sm font-medium text-slate-700">Visite technique (jours)</label>
                            <input id="inspection_alert_days" type="number" min="1" max="365" wire:model="inspection_alert_days" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                            @error('inspection_alert_days') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="license_alert_days" class="mb-1.5 block text-sm font-medium text-slate-700">Permis de conduire (jours)</label>
                            <input id="license_alert_days" type="number" min="1" max="365" wire:model="license_alert_days" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                            @error('license_alert_days') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" wire:model="alert_platform_enabled" class="rounded border-slate-300 text-[#163a6b] focus:ring-[#163a6b]">
                            Afficher les alertes sur la plateforme
                        </label>
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" wire:model="alert_email_enabled" class="rounded border-slate-300 text-[#163a6b] focus:ring-[#163a6b]">
                            Envoyer les alertes par e-mail
                        </label>
                    </div>
                </fieldset>

                <div class="flex justify-end">
                    <button type="submit" class="rounded-lg bg-[#163a6b] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Enregistrer les règles</button>
                </div>
            </div>
        </form>
    @endif

    <section class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-5 py-3 text-center text-base font-semibold tracking-wide text-white">DÉPENSES ET DEVISE</div>
        <div class="space-y-4 p-5">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-slate-500">Devise</p>
                <p class="mt-1 text-sm text-slate-700">Tous les montants sont exprimés en {{ $currency }}.</p>
            </div>
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-slate-500">Catégories de dépenses</p>
                <p class="mt-1 text-sm text-slate-500">Les dépenses du propriétaire sont classées dans ces catégories.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($categories as $category)
                        <span class="rounded-full bg-[#E7F3FF] px-3 py-1 text-sm font-medium text-[#14538C]">{{ $category->label() }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-5 py-3 text-center text-base font-semibold tracking-wide text-white">ACCÈS ET ADMINISTRATION</div>
        <div class="grid gap-3 p-5 sm:grid-cols-2">
            @if ($user->canManageUsers())
                <a href="{{ route('utilisateur') }}" class="rounded-xl border border-slate-200 px-4 py-3 hover:bg-slate-50">
                    <p class="font-medium text-slate-800">Utilisateurs</p>
                    <p class="mt-1 text-sm text-slate-500">Comptes, activation et codes d'accès.</p>
                </a>
            @endif
            @if ($user->canManageRoles())
                <a href="{{ route('roles') }}" class="rounded-xl border border-slate-200 px-4 py-3 hover:bg-slate-50">
                    <p class="font-medium text-slate-800">Rôles</p>
                    <p class="mt-1 text-sm text-slate-500">Créer les rôles et voir les comptes associés.</p>
                </a>
                <a href="{{ route('permissions') }}" class="rounded-xl border border-slate-200 px-4 py-3 hover:bg-slate-50">
                    <p class="font-medium text-slate-800">Permissions</p>
                    <p class="mt-1 text-sm text-slate-500">Définir les actions autorisées pour chaque rôle.</p>
                </a>
            @endif
            @if ($user->canViewFleet())
                <a href="{{ route('vehicles') }}" class="rounded-xl border border-slate-200 px-4 py-3 hover:bg-slate-50">
                    <p class="font-medium text-slate-800">Véhicules</p>
                    <p class="mt-1 text-sm text-slate-500">Assurance, visite technique et état du parc.</p>
                </a>
            @endif
            @if ($usesAccessCode)
                <a href="{{ route('access.change') }}" class="rounded-xl border border-slate-200 px-4 py-3 hover:bg-slate-50">
                    <p class="font-medium text-slate-800">Mon code</p>
                    <p class="mt-1 text-sm text-slate-500">Modifier le code d'accès personnel.</p>
                </a>
            @endif
        </div>
    </section>
</div>
