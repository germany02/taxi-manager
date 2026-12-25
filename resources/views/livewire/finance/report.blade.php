<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Rapport financier</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $periodLabel }} · recettes clients, versements chauffeur-propriétaire et dépenses restent séparés.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            @include('livewire.finance.partials.nav')
            <a href="{{ route('finance.report.export', ['format' => 'pdf', 'period' => $period, 'from' => $from, 'to' => $to, 'chauffeur' => $driverId, 'vehicule' => $vehicleId, 'categorie' => $category]) }}" data-confirm="Télécharger le rapport financier au format PDF ?" data-confirm-title="Export" data-confirm-accept="Télécharger" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">PDF</a>
            <a href="{{ route('finance.report.export', ['format' => 'xlsx', 'period' => $period, 'from' => $from, 'to' => $to, 'chauffeur' => $driverId, 'vehicule' => $vehicleId, 'categorie' => $category]) }}" data-confirm="Télécharger le rapport financier au format Excel ?" data-confirm-title="Export" data-confirm-accept="Télécharger" class="rounded-lg bg-[#163a6b] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Excel</a>
        </div>
    </div>

    @if (session('status'))
        <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ session('status') }}</p>
    @endif

    @include('livewire.finance.partials.period')

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid gap-3 md:grid-cols-3">
            <div>
                <label for="driver" class="mb-1.5 block text-sm font-medium text-slate-700">Chauffeur</label>
                <select id="driver" wire:model.live="driverId" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    <option value="">Tous les chauffeurs</option>
                    @foreach ($drivers as $driver)
                        <option value="{{ $driver->id }}">{{ $driver->fullName() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="vehicle" class="mb-1.5 block text-sm font-medium text-slate-700">Véhicule</label>
                <select id="vehicle" wire:model.live="vehicleId" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    <option value="">Tous les véhicules</option>
                    @foreach ($vehicles as $vehicle)
                        <option value="{{ $vehicle->id }}">{{ $vehicle->name() }} · {{ $vehicle->plate }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="category" class="mb-1.5 block text-sm font-medium text-slate-700">Catégorie de dépense</label>
                <select id="category" wire:model.live="category" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    <option value="">Toutes</option>
                    @foreach ($categories as $item)
                        <option value="{{ $item->value }}">{{ $item->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <section class="space-y-3">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Recettes clients</h2>
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Chiffre d’affaires</p>
                <p class="mt-2 text-2xl font-semibold text-[#092849]">{{ \App\Services\RevenueSplit::money($summary->revenue) }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ $receipts->count() }} recette{{ $receipts->count() > 1 ? 's' : '' }}</p>
            </article>
            <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Encaissé</p>
                <p class="mt-2 text-2xl font-semibold text-[#14538C]">{{ \App\Services\RevenueSplit::money($summary->collected) }}</p>
                <p class="mt-1 text-sm text-[#14538C]/80">Paiements reçus des clients</p>
            </article>
            <article class="rounded-2xl border border-[#E6D7A2] bg-[#FFF2CC] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#7A5B00]">Chauffeur {{ \App\Services\RevenueSplit::driverPercent() }} %</p>
                <p class="mt-2 text-2xl font-semibold text-[#7A5B00]">{{ \App\Services\RevenueSplit::money($summary->driverShares) }}</p>
                <p class="mt-1 text-sm text-[#7A5B00]/80">Part conservée par les chauffeurs</p>
            </article>
            <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Propriétaire {{ \App\Services\RevenueSplit::ownerPercent() }} %</p>
                <p class="mt-2 text-2xl font-semibold text-[#14538C]">{{ \App\Services\RevenueSplit::money($summary->ownerShares) }}</p>
                <p class="mt-1 text-sm text-[#14538C]/80">Part issue des recettes</p>
            </article>
        </div>
    </section>

    <section class="space-y-3">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Versements au propriétaire</h2>
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">À verser</p>
                <p class="mt-2 text-2xl font-semibold text-[#14538C]">{{ \App\Services\RevenueSplit::money($summary->due) }}</p>
                <p class="mt-1 text-sm text-[#14538C]/80">{{ \App\Services\RevenueSplit::ownerPercent() }} % des recettes de la période</p>
            </article>
            <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total versé</p>
                <p class="mt-2 text-2xl font-semibold text-[#092849]">{{ \App\Services\RevenueSplit::money($summary->remitted) }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ $remittances->count() }} versement{{ $remittances->count() > 1 ? 's' : '' }} réellement remis</p>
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

    <section class="space-y-3">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Dépenses</h2>
        <div class="grid gap-3 md:grid-cols-3">
            <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dépenses totales</p>
                <p class="mt-2 text-2xl font-semibold text-[#092849]">{{ \App\Services\RevenueSplit::money($summary->expenses) }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ $expenses->count() }} dépense{{ $expenses->count() > 1 ? 's' : '' }}</p>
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

    <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
            RECETTES
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Date</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Chauffeur</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Véhicule</th>
                        <th class="border border-[#B7B7B7] bg-[#1D4F91] px-2.5 py-3 text-right">Recette</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-right">Encaissé</th>
                        <th class="whitespace-nowrap border border-[#B7B7B7] bg-[#8A6A12] px-2.5 py-3 text-right">{{ \App\Services\RevenueSplit::driverPercent() }}&nbsp;%</th>
                        <th class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-3 text-right">{{ \App\Services\RevenueSplit::ownerPercent() }}&nbsp;%</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($receipts as $receipt)
                        @php
                            $collected = \App\Services\RevenueSplit::cents($receipt->collected_amount ?? 0);
                            $amount = \App\Services\RevenueSplit::cents($receipt->amount);
                            $sunday = $receipt->received_on->isSunday();
                        @endphp
                        <tr @class(['bg-slate-100' => $sunday, 'bg-white' => ! $sunday])>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 font-medium text-slate-800">
                                {{ $receipt->received_on->format('d/m/Y') }}
                                <span class="mt-0.5 block text-xs font-normal capitalize text-slate-500">
                                    {{ $receipt->received_on->locale('fr')->isoFormat('dddd') }}
                                    @if ($sunday)
                                        · Repos
                                    @endif
                                </span>
                            </td>
                            <td class="border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">{{ $receipt->driver?->fullName() ?? '—' }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">
                                {{ $receipt->vehicle?->name() ?? '—' }}
                                <span class="block text-xs text-slate-500">{{ $receipt->vehicle?->plate }}</span>
                            </td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] bg-[#E7F3FF] px-2.5 py-2.5 text-right font-semibold text-[#215967]">{{ \App\Services\RevenueSplit::money($receipt->amount) }}</td>
                            <td @class([
                                'whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-right',
                                'font-medium text-[#9E1B1B]' => $collected < $amount,
                                'text-slate-700' => $collected >= $amount,
                            ])>{{ \App\Services\RevenueSplit::money($receipt->collected_amount ?? 0) }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] bg-[#FFF2CC] px-2.5 py-2.5 text-right font-medium text-[#7A5B00]">{{ \App\Services\RevenueSplit::money($receipt->driver_share) }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-right text-slate-700">{{ \App\Services\RevenueSplit::money($receipt->owner_share) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="border border-[#B7B7B7] px-4 py-10 text-center text-slate-500">Aucune recette sur cette période.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($receipts->isNotEmpty())
                    <tfoot>
                        <tr class="bg-[#092849] text-sm font-semibold text-white">
                            <td class="border border-[#B7B7B7] px-2.5 py-3" colspan="3">Total · {{ $receipts->count() }} ligne{{ $receipts->count() > 1 ? 's' : '' }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-3 text-right">{{ \App\Services\RevenueSplit::money($summary->revenue) }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-3 text-right">{{ \App\Services\RevenueSplit::money($summary->collected) }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-3 text-right">{{ \App\Services\RevenueSplit::money($summary->driverShares) }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-3 text-right">{{ \App\Services\RevenueSplit::money($summary->ownerShares) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
            VERSEMENTS
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Date</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Chauffeur</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Véhicule</th>
                        <th class="border border-[#B7B7B7] bg-[#1F7A45] px-3 py-3 text-right">Montant versé</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Note</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($remittances as $remittance)
                        <tr class="bg-white">
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5 font-medium text-slate-800">{{ $remittance->remitted_on->format('d/m/Y') }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-2.5 text-slate-700">{{ $remittance->driver?->fullName() ?? '—' }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5 text-slate-700">
                                {{ $remittance->vehicle?->name() ?? '—' }}
                                <span class="block text-xs text-slate-500">{{ $remittance->vehicle?->plate }}</span>
                            </td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] bg-[#E5F7E9] px-3 py-2.5 text-right font-semibold text-[#1F7A45]">{{ \App\Services\RevenueSplit::money($remittance->amount) }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-2.5 text-[#1D4ED8]">{{ $remittance->label ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="border border-[#B7B7B7] px-4 py-10 text-center text-slate-500">Aucun versement sur cette période.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($remittances->isNotEmpty())
                    <tfoot>
                        <tr class="bg-[#092849] text-sm font-semibold text-white">
                            <td class="border border-[#B7B7B7] px-3 py-3" colspan="3">Total versé · {{ $remittances->count() }} versement{{ $remittances->count() > 1 ? 's' : '' }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-3 text-right">{{ \App\Services\RevenueSplit::money($summary->remitted) }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-3"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
            DÉPENSES
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Date</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Catégorie</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Véhicule</th>
                        <th class="border border-[#B7B7B7] bg-[#9E1B1B] px-3 py-3 text-right">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($expenses as $expense)
                        <tr class="bg-white">
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5 font-medium text-slate-800">{{ $expense->spent_on->format('d/m/Y') }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-2.5 text-slate-700">{{ $expense->category->label() }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5 text-slate-700">
                                {{ $expense->vehicle?->name() ?? '—' }}
                                <span class="block text-xs text-slate-500">{{ $expense->vehicle?->plate }}</span>
                            </td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] bg-[#FDECEC] px-3 py-2.5 text-right font-semibold text-[#9E1B1B]">{{ \App\Services\RevenueSplit::money($expense->amount) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="border border-[#B7B7B7] px-4 py-10 text-center text-slate-500">Aucune dépense sur cette période.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($expenses->isNotEmpty())
                    <tfoot>
                        <tr class="bg-[#092849] text-sm font-semibold text-white">
                            <td class="border border-[#B7B7B7] px-3 py-3" colspan="3">Total · {{ $expenses->count() }} ligne{{ $expenses->count() > 1 ? 's' : '' }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-3 text-right">{{ \App\Services\RevenueSplit::money($summary->expenses) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
