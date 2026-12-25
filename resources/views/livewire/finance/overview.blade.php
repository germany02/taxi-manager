<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Suivi financier</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $periodLabel }} · une saisie à la source, puis les versements et les soldes se mettent à jour automatiquement.</p>
        </div>
        @include('livewire.finance.partials.nav')
    </div>

    @include('livewire.finance.partials.period')

    @if (auth()->user()?->canViewReceipts())
    <section class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Recettes journalières</h2>
            <a href="{{ route('finance.receipts') }}" class="text-sm font-medium text-[#14538C] hover:underline">Voir les recettes</a>
        </div>
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total des recettes</p>
                <p class="mt-2 text-2xl font-semibold text-[#092849]">{{ \App\Services\RevenueSplit::money($summary->revenue) }}</p>
                <p class="mt-1 text-sm text-slate-500">Recettes générées sur la période</p>
            </article>
            <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Encaissé</p>
                <p class="mt-2 text-2xl font-semibold text-[#14538C]">{{ \App\Services\RevenueSplit::money($summary->collected) }}</p>
                <p class="mt-1 text-sm text-[#14538C]/80">Paiements reçus des clients</p>
            </article>
            <article class="rounded-2xl border border-[#E6D7A2] bg-[#FFF2CC] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#7A5B00]">Part totale des chauffeurs</p>
                <p class="mt-2 text-2xl font-semibold text-[#7A5B00]">{{ \App\Services\RevenueSplit::money($summary->driverShares) }}</p>
                <p class="mt-1 text-sm text-[#7A5B00]/80">{{ \App\Services\RevenueSplit::driverPercent() }} % conservés par les chauffeurs</p>
            </article>
            <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Part brute du propriétaire</p>
                <p class="mt-2 text-2xl font-semibold text-[#14538C]">{{ \App\Services\RevenueSplit::money($summary->ownerShares) }}</p>
                <p class="mt-1 text-sm text-[#14538C]/80">{{ \App\Services\RevenueSplit::ownerPercent() }} % issus des recettes</p>
            </article>
        </div>
    </section>
    @endif

    @if (auth()->user()?->canViewRemittances())
    <section class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Versements au propriétaire</h2>
            <a href="{{ route('finance.remittances') }}" class="text-sm font-medium text-[#14538C] hover:underline">Voir les versements</a>
        </div>
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Montant attendu</p>
                <p class="mt-2 text-2xl font-semibold text-[#14538C]">{{ \App\Services\RevenueSplit::money($summary->due) }}</p>
                <p class="mt-1 text-sm text-[#14538C]/80">{{ \App\Services\RevenueSplit::ownerPercent() }} % des recettes de la période</p>
            </article>
            <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Montant réellement versé</p>
                <p class="mt-2 text-2xl font-semibold text-[#092849]">{{ \App\Services\RevenueSplit::money($summary->remitted) }}</p>
                <p class="mt-1 text-sm text-slate-500">Sommes réellement remises par les chauffeurs</p>
            </article>
            <article @class([
                'rounded-2xl border p-4 shadow-sm',
                'border-[#B7E0C4] bg-[#E5F7E9]' => \App\Services\RevenueSplit::cents($summary->pending) === 0,
                'border-[#F0C9C9] bg-[#FDECEC]' => \App\Services\RevenueSplit::cents($summary->pending) > 0,
            ])>
                <p @class([
                    'text-xs font-semibold uppercase tracking-wide',
                    'text-[#1F7A45]' => \App\Services\RevenueSplit::cents($summary->pending) === 0,
                    'text-[#9E1B1B]' => \App\Services\RevenueSplit::cents($summary->pending) > 0,
                ])>Reste à verser</p>
                <p @class([
                    'mt-2 text-2xl font-semibold',
                    'text-[#1F7A45]' => \App\Services\RevenueSplit::cents($summary->pending) === 0,
                    'text-[#9E1B1B]' => \App\Services\RevenueSplit::cents($summary->pending) > 0,
                ])>{{ \App\Services\RevenueSplit::money($summary->pending) }}</p>
                <p @class([
                    'mt-1 text-sm',
                    'text-[#1F7A45]/80' => \App\Services\RevenueSplit::cents($summary->pending) === 0,
                    'text-[#9E1B1B]/80' => \App\Services\RevenueSplit::cents($summary->pending) > 0,
                ])>Écart encore dû sur la part propriétaire</p>
            </article>
            <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Écart versé / attendu</p>
                <p class="mt-2 text-2xl font-semibold text-[#092849]">{{ \App\Services\RevenueSplit::money($summary->gap) }}</p>
                <p class="mt-1 text-sm text-slate-500">Positif si les chauffeurs ont trop versé</p>
            </article>
        </div>
    </section>
    @endif

    @if (auth()->user()?->canViewExpenses())
    <section class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Dépenses du propriétaire</h2>
            <a href="{{ route('finance.expenses') }}" class="text-sm font-medium text-[#14538C] hover:underline">Voir les dépenses</a>
        </div>
        <div class="grid gap-3 md:grid-cols-3">
            <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dépenses totales</p>
                <p class="mt-2 text-2xl font-semibold text-[#092849]">{{ \App\Services\RevenueSplit::money($summary->expenses) }}</p>
                <p class="mt-1 text-sm text-slate-500">Toutes catégories</p>
            </article>
            <article class="rounded-2xl border border-[#F0C9C9] bg-[#FDECEC] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#9E1B1B]">Dépenses du propriétaire</p>
                <p class="mt-2 text-2xl font-semibold text-[#9E1B1B]">{{ \App\Services\RevenueSplit::money($summary->ownerExpenses) }}</p>
                <p class="mt-1 text-sm text-[#9E1B1B]/80">Déduit de la part brute propriétaire</p>
            </article>
            <article class="rounded-2xl border border-[#B7E0C4] bg-[#E5F7E9] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#1F7A45]">Part nette restante</p>
                <p class="mt-2 text-2xl font-semibold text-[#1F7A45]">{{ \App\Services\RevenueSplit::money($summary->ownerNet) }}</p>
                <p class="mt-1 text-sm text-[#1F7A45]/80">Part {{ \App\Services\RevenueSplit::ownerPercent() }} % moins dépenses du propriétaire</p>
            </article>
        </div>
    </section>
    @endif

    @if (auth()->user()?->canViewReceipts())
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
            <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
                RECETTES PAR CHAUFFEUR
            </div>
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Chauffeur</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-right">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($summary->receiptsByDriver as $row)
                        <tr class="bg-white">
                            <td class="border border-[#B7B7B7] px-3 py-2.5 text-slate-700">{{ $row['label'] }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5 text-right font-semibold text-slate-800">{{ \App\Services\RevenueSplit::money($row['total']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="border border-[#B7B7B7] px-4 py-8 text-center text-slate-500">Aucune recette sur cette période.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($summary->receiptsByDriver !== [])
                    <tfoot>
                        <tr class="bg-[#092849] text-sm font-semibold text-white">
                            <td class="border border-[#B7B7B7] px-3 py-3">Total</td>
                            <td class="border border-[#B7B7B7] px-3 py-3 text-right">{{ \App\Services\RevenueSplit::money($summary->revenue) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
            <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
                RECETTES PAR VÉHICULE
            </div>
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Véhicule</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-right">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($summary->receiptsByVehicle as $row)
                        <tr class="bg-white">
                            <td class="border border-[#B7B7B7] px-3 py-2.5 text-slate-700">{{ $row['label'] }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5 text-right font-semibold text-slate-800">{{ \App\Services\RevenueSplit::money($row['total']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="border border-[#B7B7B7] px-4 py-8 text-center text-slate-500">Aucune recette sur cette période.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($summary->receiptsByVehicle !== [])
                    <tfoot>
                        <tr class="bg-[#092849] text-sm font-semibold text-white">
                            <td class="border border-[#B7B7B7] px-3 py-3">Total</td>
                            <td class="border border-[#B7B7B7] px-3 py-3 text-right">{{ \App\Services\RevenueSplit::money($summary->revenue) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
    @endif

    @if (auth()->user()?->canViewExpenses())
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
            <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
                DÉPENSES PAR CATÉGORIE
            </div>
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Catégorie</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-right">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($summary->expensesByCategory as $row)
                        <tr class="bg-white">
                            <td class="border border-[#B7B7B7] px-3 py-2.5 text-slate-700">{{ $row['label'] }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5 text-right font-semibold text-slate-800">{{ \App\Services\RevenueSplit::money($row['total']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="border border-[#B7B7B7] px-4 py-8 text-center text-slate-500">Aucune dépense sur cette période.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($summary->expensesByCategory !== [])
                    <tfoot>
                        <tr class="bg-[#092849] text-sm font-semibold text-white">
                            <td class="border border-[#B7B7B7] px-3 py-3">Total</td>
                            <td class="border border-[#B7B7B7] px-3 py-3 text-right">{{ \App\Services\RevenueSplit::money($summary->expenses) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
            <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
                DÉPENSES PAR VÉHICULE
            </div>
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Véhicule</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-right">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($summary->expensesByVehicle as $row)
                        <tr class="bg-white">
                            <td class="border border-[#B7B7B7] px-3 py-2.5 text-slate-700">{{ $row['label'] }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5 text-right font-semibold text-slate-800">{{ \App\Services\RevenueSplit::money($row['total']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="border border-[#B7B7B7] px-4 py-8 text-center text-slate-500">Aucune dépense sur cette période.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($summary->expensesByVehicle !== [])
                    <tfoot>
                        <tr class="bg-[#092849] text-sm font-semibold text-white">
                            <td class="border border-[#B7B7B7] px-3 py-3">Total</td>
                            <td class="border border-[#B7B7B7] px-3 py-3 text-right">{{ \App\Services\RevenueSplit::money($summary->expenses) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
    @endif
</div>
