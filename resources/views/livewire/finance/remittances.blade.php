<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Versements</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $periodLabel }} · {{ \App\Services\RevenueSplit::ownerPercent() }} % de chaque recette, rapproché du montant réellement versé.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            @include('livewire.finance.partials.nav')
            @if (auth()->user()?->canWriteFinance())
                <a href="{{ route('finance.remittances.create', array_filter(['chauffeur' => $driverId ?: null, 'vehicule' => $vehicleId ?: null])) }}" class="rounded-lg bg-[#163a6b] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Nouveau versement</a>
            @endif
        </div>
    </div>

    @if (session('status'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    @include('livewire.finance.partials.period')

    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">À verser sur la période</p>
            <p class="mt-2 text-2xl font-semibold text-[#14538C]">{{ \App\Services\RevenueSplit::money($dueTotal) }}</p>
            <p class="mt-1 text-sm text-[#14538C]/80">{{ \App\Services\RevenueSplit::ownerPercent() }} % des recettes journalières</p>
        </article>
        <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total versé</p>
            <p class="mt-2 text-2xl font-semibold text-[#092849]">{{ \App\Services\RevenueSplit::money($paidTotal) }}</p>
            <p class="mt-1 text-sm text-slate-500">Sommes effectivement remises</p>
        </article>
        <article @class([
            'rounded-2xl border p-4 shadow-sm',
            'border-[#B7E0C4] bg-[#E5F7E9]' => \App\Services\RevenueSplit::cents($remainingTotal) === 0,
            'border-[#F0C9C9] bg-[#FDECEC]' => \App\Services\RevenueSplit::cents($remainingTotal) > 0,
        ])>
            <p @class([
                'text-xs font-semibold uppercase tracking-wide',
                'text-[#1F7A45]' => \App\Services\RevenueSplit::cents($remainingTotal) === 0,
                'text-[#9E1B1B]' => \App\Services\RevenueSplit::cents($remainingTotal) > 0,
            ])>Reste à verser</p>
            <p @class([
                'mt-2 text-2xl font-semibold',
                'text-[#1F7A45]' => \App\Services\RevenueSplit::cents($remainingTotal) === 0,
                'text-[#9E1B1B]' => \App\Services\RevenueSplit::cents($remainingTotal) > 0,
            ])>{{ \App\Services\RevenueSplit::money($remainingTotal) }}</p>
            <p @class([
                'mt-1 text-sm',
                'text-[#1F7A45]/80' => \App\Services\RevenueSplit::cents($remainingTotal) === 0,
                'text-[#9E1B1B]/80' => \App\Services\RevenueSplit::cents($remainingTotal) > 0,
            ])>Écart encore dû sur la part propriétaire</p>
        </article>
        <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Écart versé / attendu</p>
            <p class="mt-2 text-2xl font-semibold text-[#092849]">{{ \App\Services\RevenueSplit::money($gapTotal) }}</p>
            <p class="mt-1 text-sm text-slate-500">Positif si le chauffeur a trop versé</p>
        </article>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid gap-3 md:grid-cols-2">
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
        </div>
        <p class="mt-3 text-sm text-slate-500">Le montant attendu vient de la saisie journalière. Il n’est pas ressaisi ici.</p>
    </div>

    @if ($showDays)
        <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
            <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
                SUIVI JOURNALIER DES VERSEMENTS
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[980px] border-collapse text-sm">
                    <thead>
                        <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                            <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Date</th>
                            <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Chauffeur</th>
                            <th class="border border-[#B7B7B7] px-2.5 py-3 text-left">Véhicule</th>
                            <th class="border border-[#B7B7B7] px-2.5 py-3 text-right">Recette</th>
                            <th class="border border-[#B7B7B7] bg-[#1D4F91] px-2.5 py-3 text-right">À verser {{ \App\Services\RevenueSplit::ownerPercent() }} %</th>
                            <th class="border border-[#B7B7B7] px-2.5 py-3 text-right">Versé</th>
                            <th class="border border-[#B7B7B7] bg-[#1F7A45] px-2.5 py-3 text-right">Reste</th>
                            <th class="border border-[#B7B7B7] px-2.5 py-3 text-right">Écart</th>
                            <th class="border border-[#B7B7B7] px-2.5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($days as $day)
                            <tr @class([
                                'bg-slate-100' => $day['sunday'],
                                'bg-white' => ! $day['sunday'],
                            ])>
                                <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 font-medium text-slate-800">
                                    {{ $day['label'] }}
                                    <span class="mt-0.5 block text-xs font-normal capitalize text-slate-500">
                                        {{ $day['weekday'] }}
                                        @if ($day['sunday'])
                                            · Repos
                                        @endif
                                    </span>
                                </td>
                                <td class="border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">{{ $day['driver'] }}</td>
                                <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-slate-700">
                                    {{ $day['vehicle'] }}
                                    <span class="block text-xs text-slate-500">{{ $day['plate'] }}</span>
                                </td>
                                <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-right text-slate-700">
                                    {{ \App\Services\RevenueSplit::cents($day['receipt']) > 0 ? \App\Services\RevenueSplit::money($day['receipt']) : '—' }}
                                </td>
                                <td class="whitespace-nowrap border border-[#B7B7B7] bg-[#E7F3FF] px-2.5 py-2.5 text-right font-semibold text-[#215967]">
                                    @if ($day['future'])
                                        —
                                    @else
                                        {{ \App\Services\RevenueSplit::money($day['due']) }}
                                    @endif
                                </td>
                                <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-right font-medium text-slate-800">
                                    {{ \App\Services\RevenueSplit::cents($day['paid']) > 0 ? \App\Services\RevenueSplit::money($day['paid']) : '—' }}
                                </td>
                                <td @class([
                                    'whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-right font-semibold',
                                    'bg-[#E5F7E9] text-[#1F7A45]' => \App\Services\RevenueSplit::cents($day['remaining']) === 0,
                                    'bg-[#FDECEC] text-[#9E1B1B]' => \App\Services\RevenueSplit::cents($day['remaining']) > 0,
                                ])>
                                    @if ($day['future'])
                                        —
                                    @else
                                        {{ \App\Services\RevenueSplit::money($day['remaining']) }}
                                    @endif
                                </td>
                                <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-2.5 text-right text-slate-700">
                                    @if ($day['future'])
                                        —
                                    @else
                                        {{ \App\Services\RevenueSplit::money($day['gap']) }}
                                    @endif
                                </td>
                                <td class="border border-[#B7B7B7] px-2.5 py-2.5 text-right">
                                    @if (! $day['future'] && auth()->user()?->canWriteFinance())
                                        <a href="{{ route('finance.remittances.create', ['chauffeur' => $day['driver_id'], 'vehicule' => $day['vehicle_id'], 'jour' => $day['date']]) }}" class="font-medium text-[#14538C] hover:underline">Verser</a>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="border border-[#B7B7B7] px-4 py-10 text-center text-slate-500">Aucune journée saisie sur cette période.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($days !== [])
                        <tfoot>
                            <tr class="bg-[#092849] text-sm font-semibold text-white">
                                <td class="border border-[#B7B7B7] px-2.5 py-3" colspan="4">Total de la période</td>
                                <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-3 text-right">{{ \App\Services\RevenueSplit::money($dueTotal) }}</td>
                                <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-3 text-right">{{ \App\Services\RevenueSplit::money($paidTotal) }}</td>
                                <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-3 text-right">{{ \App\Services\RevenueSplit::money($remainingTotal) }}</td>
                                <td class="whitespace-nowrap border border-[#B7B7B7] px-2.5 py-3 text-right">{{ \App\Services\RevenueSplit::money($gapTotal) }}</td>
                                <td class="border border-[#B7B7B7] px-2.5 py-3"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
            HISTORIQUE DES VERSEMENTS
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Date</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Chauffeur</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Véhicule</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-right">Montant versé</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Note</th>
                        <th class="border border-[#B7B7B7] px-3 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($remittances as $remittance)
                        <tr class="bg-white">
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5 font-medium text-slate-800">{{ $remittance->remitted_on->format('d/m/Y') }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-2.5 text-slate-700">{{ $remittance->driver?->fullName() ?? '—' }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5 text-slate-700">{{ $remittance->vehicle?->plate ?? '—' }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] bg-[#E5F7E9] px-3 py-2.5 text-right font-semibold text-[#1F7A45]">{{ \App\Services\RevenueSplit::money($remittance->amount) }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-2.5 text-[#1D4ED8]">{{ $remittance->label ?: '—' }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-2.5 text-right">
                                @if (auth()->user()?->canWriteFinance())
                                    <a href="{{ route('finance.remittances.edit', $remittance) }}" class="font-medium text-[#14538C] hover:underline">Modifier</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="border border-[#B7B7B7] px-4 py-10 text-center text-slate-500">Aucun versement sur cette période.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($remittances->total() > 0)
                    <tfoot>
                        <tr class="bg-[#092849] text-sm font-semibold text-white">
                            <td class="border border-[#B7B7B7] px-3 py-3" colspan="3">Total versé sur la période</td>
                            <td class="border border-[#B7B7B7] px-3 py-3 text-right">{{ \App\Services\RevenueSplit::money($paidTotal) }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-3" colspan="2">{{ $remittances->total() }} versement{{ $remittances->total() > 1 ? 's' : '' }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div>
        {{ $remittances->links() }}
    </div>
</div>
