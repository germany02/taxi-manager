<div class="space-y-5 transition-opacity duration-200" wire:loading.class="opacity-60">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">{{ auth()->user()?->isAdmin() ? 'Mon activité' : 'Tableau de bord' }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ auth()->user()?->isAdmin() ? 'Effectifs, parc et flux d\'argent de votre propre espace.' : 'Effectifs, état du parc et flux d\'argent.' }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if (auth()->user()?->canWriteFinance())
                <a href="{{ route('finance.receipts.daily') }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Saisie</a>
            @endif
            @if (auth()->user()?->canViewFinance())
                <a href="{{ route('finance') }}" class="rounded-lg bg-[#163a6b] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Suivi financier</a>
            @endif
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid gap-3 md:grid-cols-[14rem_1fr]">
            <div>
                <label for="period" class="mb-1.5 block text-sm font-medium text-slate-700">Période</label>
                <select id="period" wire:model.live="period" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    <option value="today">Aujourd'hui</option>
                    <option value="week">Cette semaine</option>
                    <option value="month">Ce mois</option>
                    <option value="year">Cette année</option>
                    <option value="custom">Période personnalisée</option>
                </select>
            </div>
            @if ($period === 'custom')
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="from" class="mb-1.5 block text-sm font-medium text-slate-700">Du</label>
                        <input id="from" type="date" wire:model.live="from" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    </div>
                    <div>
                        <label for="to" class="mb-1.5 block text-sm font-medium text-slate-700">Au</label>
                        <input id="to" type="date" wire:model.live="to" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
                    </div>
                </div>
            @else
                <div class="flex items-end">
                    <p class="pb-2 text-sm text-slate-500">{{ $periodLabel }}</p>
                </div>
            @endif
        </div>
        @if ($rangeError)
            <p class="mt-2 text-sm text-red-600">{{ $rangeError }}</p>
        @elseif ($period === 'custom')
            <p class="mt-2 text-sm text-slate-500">{{ $periodLabel }}</p>
        @endif
    </div>

    @if (auth()->user()?->canViewFleet())
    <section class="space-y-3">
        <div>
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Effectifs</h2>
            <p class="mt-1 text-sm text-slate-500">Chauffeurs et véhicules : situation actuelle. Courses : période choisie.</p>
        </div>
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Chauffeurs</p>
                <p class="mt-2 text-2xl font-semibold text-[#092849]" data-count-up data-format="count" data-value="{{ $metrics->driverCount }}">{{ $metrics->driverCount }}</p>
                <p class="mt-1 text-sm text-slate-500">Fiches enregistrées</p>
            </article>
            <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Véhicules</p>
                <p class="mt-2 text-2xl font-semibold text-[#14538C]" data-count-up data-format="count" data-value="{{ $metrics->vehicleCount }}">{{ $metrics->vehicleCount }}</p>
                <p class="mt-1 text-sm text-[#14538C]/80">Véhicules enregistrés</p>
            </article>
            <article class="rounded-2xl border border-[#B7E0C4] bg-[#E5F7E9] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#1F7A45]">Affectés</p>
                <p class="mt-2 text-2xl font-semibold text-[#1F7A45]" data-count-up data-format="count" data-value="{{ $metrics->assignedVehicles }}">{{ $metrics->assignedVehicles }}</p>
                <p class="mt-1 text-sm text-[#1F7A45]/80">Véhicules confiés à un chauffeur</p>
            </article>
            <article class="rounded-2xl border border-[#E6D7A2] bg-[#FFF2CC] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#7A5B00]">Courses</p>
                <p class="mt-2 text-2xl font-semibold text-[#7A5B00]" data-count-up data-format="count" data-value="{{ $metrics->tripCount }}">{{ $metrics->tripCount }}</p>
                <p class="mt-1 text-sm text-[#7A5B00]/80">Courses de la période</p>
            </article>
        </div>
    </section>
    @endif

    @if (auth()->user()?->canViewFinance())
    <section class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Flux sur la période</h2>
            @if (auth()->user()?->canViewReceipts())
                <a href="{{ route('finance.receipts') }}" class="text-sm font-medium text-[#14538C] hover:underline">Voir les recettes</a>
            @endif
        </div>
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            @if (auth()->user()?->canViewReceipts())
            <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Recettes</p>
                <p class="mt-2 text-2xl font-semibold text-[#092849]" data-count-up data-format="money" data-value="{{ $metrics->receipts }}">{{ \App\Services\DashboardMetrics::money($metrics->receipts) }}</p>
                <p class="mt-1 text-sm text-slate-500">Recettes de la période</p>
            </article>
            @endif
            @if (auth()->user()?->canViewRemittances())
            <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Versements</p>
                <p class="mt-2 text-2xl font-semibold text-[#14538C]" data-count-up data-format="money" data-value="{{ $metrics->remittances }}">{{ \App\Services\DashboardMetrics::money($metrics->remittances) }}</p>
                <p class="mt-1 text-sm text-[#14538C]/80">Sommes remises au propriétaire</p>
            </article>
            @endif
            @if (auth()->user()?->canViewExpenses())
            <article class="rounded-2xl border border-[#F0C9C9] bg-[#FDECEC] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#9E1B1B]">Dépenses</p>
                <p class="mt-2 text-2xl font-semibold text-[#9E1B1B]" data-count-up data-format="money" data-value="{{ $metrics->expenses }}">{{ \App\Services\DashboardMetrics::money($metrics->expenses) }}</p>
                <p class="mt-1 text-sm text-[#9E1B1B]/80">Dépenses du propriétaire</p>
            </article>
            @endif
            @if (auth()->user()?->canViewReceipts() && auth()->user()?->canViewExpenses())
            <article @class([
                'rounded-2xl border p-4 shadow-sm',
                'border-[#B7E0C4] bg-[#E5F7E9]' => $metrics->balance() >= 0,
                'border-[#F0C9C9] bg-[#FDECEC]' => $metrics->balance() < 0,
            ])>
                <p @class([
                    'text-xs font-semibold uppercase tracking-wide',
                    'text-[#1F7A45]' => $metrics->balance() >= 0,
                    'text-[#9E1B1B]' => $metrics->balance() < 0,
                ])>Solde</p>
                <p @class([
                    'mt-2 text-2xl font-semibold',
                    'text-[#1F7A45]' => $metrics->balance() >= 0,
                    'text-[#9E1B1B]' => $metrics->balance() < 0,
                ]) data-count-up data-format="money" data-value="{{ $metrics->balance() }}">{{ \App\Services\DashboardMetrics::money($metrics->balance()) }}</p>
                <p @class([
                    'mt-1 text-sm',
                    'text-[#1F7A45]/80' => $metrics->balance() >= 0,
                    'text-[#9E1B1B]/80' => $metrics->balance() < 0,
                ])>Recettes moins dépenses</p>
            </article>
            @endif
        </div>
    </section>
    @endif

    @if (auth()->user()?->canViewFleet())
    @php
        $fleet = max($metrics->vehicleCount, 1);
        $fleetRows = [
            ['label' => 'Disponibles', 'count' => $metrics->availableVehicles, 'tone' => 'green'],
            ['label' => 'Affectés', 'count' => $metrics->assignedVehicles, 'tone' => 'blue'],
            ['label' => 'En panne', 'count' => $metrics->brokenVehicles, 'tone' => 'red'],
            ['label' => 'En maintenance', 'count' => $metrics->maintenanceVehicles, 'tone' => 'amber'],
        ];
    @endphp

    <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
            ÉTAT DU PARC
        </div>
        <div class="border-b border-[#B7B7B7] px-4 py-4">
            <div class="flex h-3 overflow-hidden rounded-full bg-slate-100">
                <div class="bg-[#1F7A45]" data-bar data-width="{{ number_format(($metrics->availableVehicles / $fleet) * 100, 2, '.', '') }}" style="width: {{ ($metrics->availableVehicles / $fleet) * 100 }}%"></div>
                <div class="bg-[#14538C]" data-bar data-width="{{ number_format(($metrics->assignedVehicles / $fleet) * 100, 2, '.', '') }}" style="width: {{ ($metrics->assignedVehicles / $fleet) * 100 }}%"></div>
                <div class="bg-[#9E1B1B]" data-bar data-width="{{ number_format(($metrics->brokenVehicles / $fleet) * 100, 2, '.', '') }}" style="width: {{ ($metrics->brokenVehicles / $fleet) * 100 }}%"></div>
                <div class="bg-[#7A5B00]" data-bar data-width="{{ number_format(($metrics->maintenanceVehicles / $fleet) * 100, 2, '.', '') }}" style="width: {{ ($metrics->maintenanceVehicles / $fleet) * 100 }}%"></div>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[520px] border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Statut</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-right">Véhicules</th>
                        <th class="border border-[#B7B7B7] px-2.5 py-3 text-right">Part du parc</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($fleetRows as $row)
                        <tr class="bg-white">
                            <td @class([
                                'border border-[#B7B7B7] px-2.5 py-2.5 font-medium',
                                'bg-[#E5F7E9] text-[#1F7A45]' => $row['tone'] === 'green',
                                'bg-[#E7F3FF] text-[#14538C]' => $row['tone'] === 'blue',
                                'bg-[#FDECEC] text-[#9E1B1B]' => $row['tone'] === 'red',
                                'bg-[#FFF2CC] text-[#7A5B00]' => $row['tone'] === 'amber',
                            ])>{{ $row['label'] }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-right font-semibold text-slate-800" data-count-up data-format="count" data-value="{{ $row['count'] }}">{{ $row['count'] }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-right text-slate-700">
                                {{ $metrics->vehicleCount === 0 ? 0 : (int) round(($row['count'] / $metrics->vehicleCount) * 100) }} %
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-[#092849] text-sm font-semibold text-white">
                        <td class="border border-[#B7B7B7] px-2.5 py-3">Total</td>
                        <td class="border border-[#B7B7B7] px-2.5 py-3 text-right">{{ $metrics->vehicleCount }}</td>
                        <td class="border border-[#B7B7B7] px-2.5 py-3 text-right">{{ $metrics->vehicleCount === 0 ? 0 : 100 }} %</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-2">
        @if (auth()->user()?->canViewFleet() || auth()->user()?->canViewRemittances())
        <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
            <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
                INDICATEURS
            </div>
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Indicateur</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-right">Valeur</th>
                    </tr>
                </thead>
                <tbody>
                    @if (auth()->user()?->canViewFleet())
                    <tr class="bg-white">
                        <td class="border border-[#B7B7B7] px-3 py-2.5 text-slate-700">
                            Taux d'affectation
                            <span class="mt-0.5 block text-xs text-slate-500">Part des véhicules actuellement affectés à un chauffeur.</span>
                        </td>
                        <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5 text-right font-semibold text-[#092849]" data-count-up data-format="percent" data-value="{{ $metrics->assignmentRate() }}">{{ $metrics->assignmentRate() }} %</td>
                    </tr>
                    @endif
                    @if (auth()->user()?->canViewReceipts() && auth()->user()?->canViewRemittances())
                    <tr class="bg-white">
                        <td class="border border-[#B7B7B7] px-3 py-2.5 text-slate-700">
                            Part versée
                            <span class="mt-0.5 block text-xs text-slate-500">Versements rapportés aux recettes de la période.</span>
                        </td>
                        <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5 text-right font-semibold text-[#092849]" data-count-up data-format="percent" data-value="{{ $metrics->remittanceRate() }}">{{ $metrics->remittanceRate() }} %</td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </div>
        @endif

        @if (auth()->user()?->canViewFleet())
        <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
            <div class="flex items-center justify-between bg-[#092849] px-4 py-3 text-base font-semibold tracking-wide text-white">
                <span></span>
                <span>ALERTES</span>
                <a href="{{ route('alerts') }}" class="text-xs font-medium text-blue-100 hover:underline">Tout voir</a>
            </div>
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Suivi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($metrics->alerts as $alert)
                        <tr>
                            <td @class([
                                'border border-[#B7B7B7] px-3 py-2.5',
                                'bg-[#FFF2CC] text-[#7A5B00]' => $alert['tone'] === 'warning',
                                'bg-[#E7F3FF] text-[#14538C]' => $alert['tone'] === 'info',
                            ])>{{ $alert['text'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="border border-[#B7B7B7] px-4 py-8 text-center text-slate-500">Aucune alerte pour le moment.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($metrics->alerts !== [])
                    <tfoot>
                        <tr class="bg-[#092849] text-sm font-semibold text-white">
                            <td class="border border-[#B7B7B7] px-3 py-3">
                                {{ count($metrics->alerts) }} alerte{{ count($metrics->alerts) > 1 ? 's' : '' }}
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        @endif
    </div>
</div>
