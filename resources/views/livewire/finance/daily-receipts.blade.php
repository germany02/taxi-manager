<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Saisie du jour</h1>
            <p class="mt-1 text-sm text-slate-500">Une ligne par jour travaillé. Les montants sont enregistrés après confirmation. Videz une case pour retirer une journée non travaillée.</p>
        </div>
        @include('livewire.finance.partials.nav')
    </div>

    @if ($notice)
        <p data-notice class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $notice }}</p>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
        <button type="button" wire:click="previousMonth" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">← Mois précédent</button>
        <p class="text-base font-semibold text-slate-900">{{ $monthValid ? $monthLabel : 'Mois invalide' }}</p>
        <button type="button" wire:click="nextMonth" @disabled(! $canGoNext) class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40">Mois suivant →</button>
    </div>

    @unless ($monthValid)
        <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800">Choisissez un mois valide.</p>
    @endunless

    @error('month') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

    <div class="grid gap-3 lg:grid-cols-4">
        <div>
            <label for="driverId" class="mb-1.5 block text-sm font-medium text-slate-700">Chauffeur</label>
            <select id="driverId" wire:model.live="driverId" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm">
                @forelse ($drivers as $option)
                    <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                @empty
                    <option value="">Aucune affectation ce mois</option>
                @endforelse
            </select>
            @error('driverId') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <p class="mb-1.5 block text-sm font-medium text-slate-700">Véhicule affecté</p>
            <p class="rounded-lg border border-[#B7D4F0] bg-[#E7F3FF] px-3 py-2.5 text-sm font-medium text-[#14538C]">{{ $vehicleLabel }}</p>
        </div>
        <div>
            <label for="method" class="mb-1.5 block text-sm font-medium text-slate-700">Mode d'encaissement</label>
            <select id="method" wire:model="method" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm">
                @foreach ($methods as $paymentMethod)
                    <option value="{{ $paymentMethod->value }}">{{ $paymentMethod->label() }}</option>
                @endforeach
            </select>
        </div>
        <label class="flex items-end gap-2 pb-2.5 text-sm text-slate-700">
            <input type="checkbox" wire:model="collected" class="rounded border-slate-300 text-[#2f6bff] focus:ring-[#2f6bff]">
            Marquer comme encaissé
        </label>
    </div>

    <div class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div>
            <label for="defaultAmount" class="mb-1.5 block text-sm font-medium text-slate-700">Montant habituel</label>
            <input id="defaultAmount" type="text" inputmode="decimal" wire:model="defaultAmount" placeholder="17000" class="w-40 rounded-lg border border-slate-200 px-3 py-2 text-sm">
            @error('defaultAmount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <button type="button" wire:click="fillEmpty" data-confirm="Remplir les jours vides avec le montant habituel et enregistrer ces recettes ?" data-confirm-title="Saisie financière" data-confirm-accept="Remplir et enregistrer" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Remplir les jours vides</button>
        <p class="text-sm text-slate-500">Les dimanches restent modifiables si le taxi a roulé. Une case vide n’est pas comptée.</p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
            SUIVI QUOTIDIEN — RECETTES & DÉPENSES DU TAXI
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-[1180px] w-full border-collapse text-center text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-3 py-3">Date</th>
                        <th class="border border-[#B7B7B7] px-3 py-3">Jour</th>
                        <th class="border border-[#B7B7B7] px-3 py-3">Véhicule</th>
                        <th class="border border-[#B7B7B7] px-3 py-3">Recette du jour</th>
                        <th class="whitespace-nowrap border border-[#B7B7B7] px-3 py-3">Chauffeur {{ \App\Services\RevenueSplit::driverPercent() }}&nbsp;%</th>
                        <th class="whitespace-nowrap border border-[#B7B7B7] px-3 py-3">Propriétaire {{ \App\Services\RevenueSplit::ownerPercent() }}&nbsp;%</th>
                        <th class="border border-[#B7B7B7] bg-[#9E1B1B] px-3 py-3">Dépenses propriétaire</th>
                        <th class="border border-[#B7B7B7] px-3 py-3">Motif / détail</th>
                        <th class="border border-[#B7B7B7] bg-[#8A6A12] px-3 py-3">Dépenses chauffeur</th>
                        <th class="border border-[#B7B7B7] bg-[#1F7A45] px-3 py-3">Solde du jour</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($days as $day)
                        <tr @class([
                            'bg-slate-100' => $day['sunday'],
                            'bg-white' => ! $day['sunday'],
                        ])>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2 font-medium text-slate-800">{{ $day['label'] }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2 text-slate-600">
                                {{ $day['weekday'] }}
                                @if ($day['sunday'])
                                    <span class="mt-0.5 block text-xs text-slate-500">Repos</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2 text-slate-700">
                                @if ($day['vehicle'])
                                    {{ $day['vehicle']->name() }}
                                    <span class="block text-xs text-slate-500">{{ $day['vehicle']->plate }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="border border-[#B7B7B7] bg-[#E7F3FF] px-2 py-1.5">
                                @if ($day['editable'])
                                    <input
                                        type="text"
                                        inputmode="decimal"
                                        wire:model="amounts.{{ $day['date'] }}"
                                        placeholder="{{ $day['sunday'] ? 'Repos' : '0' }}"
                                        class="w-28 rounded border border-[#B7D4F0] bg-white px-2 py-1.5 text-center text-sm text-[#215967] outline-none focus:border-[#14538C]"
                                    >
                                    @if ($day['receipt'])
                                        <span class="mt-1 block text-[11px] font-medium text-emerald-700">Enregistrée</span>
                                    @endif
                                @else
                                    <span class="text-slate-400">{{ $day['future'] ? '—' : 'Non affecté' }}</span>
                                @endif
                                @error('amounts.'.$day['date']) <p class="mt-1 text-left text-xs text-red-600">{{ $message }}</p> @enderror
                            </td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2 text-slate-700">
                                {{ $day['split'] ? \App\Services\RevenueSplit::money($day['split']['driver']) : '—' }}
                            </td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2 text-slate-700">
                                {{ $day['split'] ? \App\Services\RevenueSplit::money($day['split']['owner']) : '—' }}
                            </td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] bg-[#FDECEC] px-3 py-2 font-medium text-[#9E1B1B]">
                                {{ \App\Services\RevenueSplit::cents($day['ownerExpenses']) > 0 ? \App\Services\RevenueSplit::money($day['ownerExpenses']) : '—' }}
                            </td>
                            <td class="border border-[#B7B7B7] px-3 py-2 text-left text-[#1D4ED8]">{{ $day['motif'] !== '' ? $day['motif'] : '—' }}</td>
                            <td class="whitespace-nowrap border border-[#B7B7B7] bg-[#FFF2CC] px-3 py-2 text-[#7A5B00]">
                                {{ \App\Services\RevenueSplit::cents($day['driverExpenses']) > 0 ? \App\Services\RevenueSplit::money($day['driverExpenses']) : '—' }}
                            </td>
                            <td @class([
                                'whitespace-nowrap border border-[#B7B7B7] px-3 py-2 font-semibold',
                                'bg-[#E5F7E9] text-[#1F7A45]' => $day['balance'] === null || \App\Services\RevenueSplit::cents($day['balance']) >= 0,
                                'bg-[#FDECEC] text-[#9E1B1B]' => $day['balance'] !== null && \App\Services\RevenueSplit::cents($day['balance']) < 0,
                            ])>
                                {{ $day['balance'] !== null ? \App\Services\RevenueSplit::money($day['balance']) : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="border border-[#B7B7B7] px-4 py-8 text-slate-500">Aucun chauffeur affecté pour ce mois.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($days !== [])
                    <tfoot>
                        <tr class="bg-[#092849] text-sm font-semibold text-white">
                            <td class="border border-[#B7B7B7] px-3 py-3" colspan="3">Total du mois</td>
                            <td class="border border-[#B7B7B7] px-3 py-3">{{ \App\Services\RevenueSplit::money($total) }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-3">{{ \App\Services\RevenueSplit::money($driverTotal) }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-3">{{ \App\Services\RevenueSplit::money($ownerTotal) }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-3">{{ \App\Services\RevenueSplit::money($ownerExpenseTotal) }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-3">{{ $entered }} jour(s) saisi(s)</td>
                            <td class="border border-[#B7B7B7] px-3 py-3">{{ \App\Services\RevenueSplit::money($driverExpenseTotal) }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-3">{{ \App\Services\RevenueSplit::money($balanceTotal) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-500">Seules les journées saisies alimentent Recettes et Versements. Les dépenses se saisissent dans Finances → Dépenses.</p>
        <button type="button" wire:click="save" data-confirm="Enregistrer les recettes saisies pour ce mois ?" data-confirm-title="Saisie financière" data-confirm-accept="Enregistrer" class="rounded-lg bg-[#163a6b] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Enregistrer le mois</button>
    </div>
</div>
