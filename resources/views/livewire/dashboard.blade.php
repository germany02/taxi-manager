<div class="space-y-6 transition-opacity duration-200" wire:loading.class="opacity-60">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Tableau de bord</h1>
            <p class="mt-1 text-sm text-slate-500">Effectifs, état du parc et flux d'argent.</p>
        </div>

        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <label for="period" class="mb-1.5 block text-sm font-medium text-slate-700">Période</label>
            <select id="period" wire:model.live="period" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
                <option value="today">Aujourd'hui</option>
                <option value="week">Cette semaine</option>
                <option value="month">Ce mois</option>
                <option value="year">Cette année</option>
                <option value="custom">Période personnalisée</option>
            </select>

            @if ($period === 'custom')
                <div class="mt-3 grid grid-cols-2 gap-3">
                    <div>
                        <label for="from" class="mb-1 block text-xs font-medium text-slate-500">Du</label>
                        <input id="from" type="date" wire:model.live="from" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
                    </div>
                    <div>
                        <label for="to" class="mb-1 block text-xs font-medium text-slate-500">Au</label>
                        <input id="to" type="date" wire:model.live="to" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
                    </div>
                </div>
            @endif

            @if ($rangeError)
                <p class="mt-2 text-sm text-red-600">{{ $rangeError }}</p>
            @else
                <p class="mt-2 text-xs text-slate-400">{{ $periodLabel }}</p>
            @endif
        </div>
    </div>

    <section class="space-y-3">
        <div>
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-400">Effectifs</h2>
            <p class="text-xs text-slate-400">Chauffeurs et véhicules : situation actuelle. Courses : période choisie.</p>
        </div>
        <div class="grid gap-4 md:grid-cols-3">
            <x-stat-card label="Chauffeurs" :value="$metrics->driverCount" hint="Inscrits" tone="blue" format="count">
                <x-slot:icon>
                    <x-nav-icon name="users" class="h-7 w-7" />
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card label="Véhicules" :value="$metrics->vehicleCount" hint="Enregistrés" tone="green" format="count">
                <x-slot:icon>
                    <x-nav-icon name="car" class="h-7 w-7" />
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card label="Courses" :value="$metrics->tripCount" hint="Sur la période" tone="amber" format="count">
                <x-slot:icon>
                    <x-nav-icon name="pin" class="h-7 w-7" />
                </x-slot:icon>
            </x-stat-card>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-400">État du parc</h2>
        @php
            $fleet = max($metrics->vehicleCount, 1);
        @endphp
        <div class="mt-4 flex h-3 overflow-hidden rounded-full bg-slate-100">
            <div class="bg-emerald-500" data-bar data-width="{{ number_format(($metrics->availableVehicles / $fleet) * 100, 2, '.', '') }}" style="width: {{ ($metrics->availableVehicles / $fleet) * 100 }}%"></div>
            <div class="bg-[#2f6bff]" data-bar data-width="{{ number_format(($metrics->assignedVehicles / $fleet) * 100, 2, '.', '') }}" style="width: {{ ($metrics->assignedVehicles / $fleet) * 100 }}%"></div>
            <div class="bg-red-500" data-bar data-width="{{ number_format(($metrics->brokenVehicles / $fleet) * 100, 2, '.', '') }}" style="width: {{ ($metrics->brokenVehicles / $fleet) * 100 }}%"></div>
            <div class="bg-amber-500" data-bar data-width="{{ number_format(($metrics->maintenanceVehicles / $fleet) * 100, 2, '.', '') }}" style="width: {{ ($metrics->maintenanceVehicles / $fleet) * 100 }}%"></div>
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <p class="text-2xl font-semibold text-slate-900" data-count-up data-format="count" data-value="{{ $metrics->availableVehicles }}">{{ $metrics->availableVehicles }}</p>
                <p class="text-sm text-emerald-600">Disponibles</p>
            </div>
            <div>
                <p class="text-2xl font-semibold text-slate-900" data-count-up data-format="count" data-value="{{ $metrics->assignedVehicles }}">{{ $metrics->assignedVehicles }}</p>
                <p class="text-sm text-[#2f6bff]">Affectés</p>
            </div>
            <div>
                <p class="text-2xl font-semibold text-slate-900" data-count-up data-format="count" data-value="{{ $metrics->brokenVehicles }}">{{ $metrics->brokenVehicles }}</p>
                <p class="text-sm text-red-600">En panne</p>
            </div>
            <div>
                <p class="text-2xl font-semibold text-slate-900" data-count-up data-format="count" data-value="{{ $metrics->maintenanceVehicles }}">{{ $metrics->maintenanceVehicles }}</p>
                <p class="text-sm text-amber-600">En maintenance</p>
            </div>
        </div>
    </section>

    <section class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-400">Flux sur la période</h2>
            <a href="{{ route('finance') }}" class="text-sm font-medium text-[#2f6bff]">Voir le suivi financier</a>
        </div>
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Recettes" :value="\App\Services\DashboardMetrics::money($metrics->receipts)" :raw="$metrics->receipts" tone="green" size="text-xl" format="money">
                <x-slot:icon>
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card label="Versements" :value="\App\Services\DashboardMetrics::money($metrics->remittances)" :raw="$metrics->remittances" tone="blue" size="text-xl" format="money">
                <x-slot:icon>
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card label="Dépenses" :value="\App\Services\DashboardMetrics::money($metrics->expenses)" :raw="$metrics->expenses" tone="red" size="text-xl" format="money">
                <x-slot:icon>
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                </x-slot:icon>
            </x-stat-card>
            <x-stat-card label="Solde" :value="\App\Services\DashboardMetrics::money($metrics->balance())" :raw="$metrics->balance()" :tone="$metrics->balance() >= 0 ? 'green' : 'red'" hint="Recettes moins dépenses" size="text-xl" format="money">
                <x-slot:icon>
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/></svg>
                </x-slot:icon>
            </x-stat-card>
        </div>
    </section>

    <section class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-400">Indicateurs</h2>
            <dl class="mt-4 space-y-4">
                <div>
                    <dt class="text-sm text-slate-500">Taux d'affectation</dt>
                    <dd class="mt-1 text-2xl font-semibold text-slate-900" data-count-up data-format="percent" data-value="{{ $metrics->assignmentRate() }}">{{ $metrics->assignmentRate() }} %</dd>
                    <p class="text-xs text-slate-400">Part des véhicules actuellement affectés à un chauffeur.</p>
                </div>
                <div>
                    <dt class="text-sm text-slate-500">Part versée</dt>
                    <dd class="mt-1 text-2xl font-semibold text-slate-900" data-count-up data-format="percent" data-value="{{ $metrics->remittanceRate() }}">{{ $metrics->remittanceRate() }} %</dd>
                    <p class="text-xs text-slate-400">Versements rapportés aux recettes de la période.</p>
                </div>
            </dl>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-400">Alertes</h2>
            @if ($metrics->alerts === [])
                <p class="mt-4 text-sm text-slate-500">Aucune alerte pour le moment.</p>
            @else
                <ul class="mt-4 space-y-3">
                    @foreach ($metrics->alerts as $alert)
                        <li class="flex gap-3 text-sm leading-6 text-slate-700">
                            <span @class([
                                'mt-2 h-2.5 w-2.5 shrink-0 rounded-full',
                                'bg-amber-500' => $alert['tone'] === 'warning',
                                'bg-[#2f6bff]' => $alert['tone'] === 'info',
                            ])></span>
                            <span>{{ $alert['text'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
</div>
