<div class="space-y-5">
    <div>
        <h1 class="text-2xl font-semibold text-slate-900">Tableau de bord</h1>
        <p class="mt-1 text-sm text-slate-500">Gestion de la plateforme et des comptes propriétaires. Votre activité personnelle est présentée ci-dessous.</p>
    </div>

    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Propriétaires</p>
            <p class="mt-2 text-2xl font-semibold text-[#092849]">{{ $ownerCount }}</p>
            <p class="mt-1 text-sm text-slate-500">Espaces indépendants</p>
        </article>
        <article class="rounded-2xl border border-[#B7E0C4] bg-[#E5F7E9] p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#1F7A45]">Propriétaires actifs</p>
            <p class="mt-2 text-2xl font-semibold text-[#1F7A45]">{{ $activeOwnerCount }}</p>
            <p class="mt-1 text-sm text-[#1F7A45]/80">Peuvent ouvrir leur espace</p>
        </article>
        <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Administrateurs</p>
            <p class="mt-2 text-2xl font-semibold text-[#14538C]">{{ $adminCount }}</p>
            <p class="mt-1 text-sm text-[#14538C]/80">Gestion de la plateforme</p>
        </article>
        <article @class([
            'rounded-2xl border p-4 shadow-sm',
            'border-[#B7B7B7] bg-white' => $inactiveOwnerCount === 0,
            'border-[#F0C9C9] bg-[#FDECEC]' => $inactiveOwnerCount > 0,
        ])>
            <p @class([
                'text-xs font-semibold uppercase tracking-wide',
                'text-slate-500' => $inactiveOwnerCount === 0,
                'text-[#9E1B1B]' => $inactiveOwnerCount > 0,
            ])>Espaces désactivés</p>
            <p @class([
                'mt-2 text-2xl font-semibold',
                'text-[#092849]' => $inactiveOwnerCount === 0,
                'text-[#9E1B1B]' => $inactiveOwnerCount > 0,
            ])>{{ $inactiveOwnerCount }}</p>
            <p class="mt-1 text-sm text-slate-500">Comptes propriétaires fermés</p>
        </article>
    </div>

    <div class="rounded-2xl border border-[#B7B7B7] bg-white p-5 shadow-sm">
        <p class="text-sm text-slate-600">L'administrateur crée et active les comptes propriétaires. Les chauffeurs, véhicules, recettes, versements et dépenses des autres propriétaires restent confidentiels. Vous gérez uniquement votre propre activité.</p>
        <a href="{{ route('utilisateur') }}" class="mt-4 inline-flex rounded-lg bg-[#163a6b] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Gérer les comptes propriétaires</a>
    </div>
</div>
