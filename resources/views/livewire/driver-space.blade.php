<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <h1 class="text-2xl font-semibold text-slate-900">Mon espace</h1>
        @if ($driver)
            <p class="mt-1 text-sm text-slate-500">Bonjour {{ $driver->first_name }}, voici vos jours travaillés et votre prime du mois.</p>
        @endif
    </div>

    @if (! $driver)
        <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800">Votre compte n'est pas encore relié à une fiche chauffeur. Contactez l'administrateur.</p>
    @else
        <div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
            <button type="button" wire:click="previousMonth" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">← Précédent</button>
            <p class="text-base font-semibold text-slate-900">{{ $monthLabel }}</p>
            <button type="button" wire:click="nextMonth" @disabled(! $canGoNext) class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40">Suivant →</button>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            <article class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-sm text-slate-500">Jours travaillés</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ $daysWorked }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-sm text-slate-500">Total versé</p>
                <p class="mt-1 text-lg font-semibold text-slate-900">{{ $paid }}</p>
            </article>
            <article class="rounded-2xl border border-[#2f6bff]/30 bg-blue-50 p-4">
                <p class="text-sm text-slate-600">Ma prime du mois (25 %)</p>
                <p class="mt-1 text-2xl font-semibold text-[#163a6b]">{{ $bonus }}</p>
            </article>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full min-w-[460px] text-left text-sm">
                <thead class="border-b border-slate-100 text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Jour</th>
                        <th class="px-4 py-3 font-medium">Véhicule</th>
                        <th class="px-4 py-3 font-medium">Montant versé</th>
                        <th class="px-4 py-3 font-medium">Ma part (25 %)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($receipts as $receipt)
                        <tr class="border-b border-slate-50">
                            <td class="whitespace-nowrap px-4 py-3">{{ ucfirst($receipt->received_on->locale('fr')->isoFormat('ddd D MMM')) }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $receipt->vehicle?->plate ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ \App\Services\RevenueSplit::money($receipt->amount) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-medium">{{ \App\Services\RevenueSplit::money($receipt->driver_share) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-slate-500">Aucun jour travaillé enregistré pour ce mois.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
