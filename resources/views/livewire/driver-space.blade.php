<div class="mx-auto max-w-4xl space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Mon espace</h1>
            @if ($driver)
                <p class="mt-1 text-sm text-slate-500">Bonjour {{ $driver->first_name }}, voici vos informations, vos journées, vos recettes, vos versements et vos primes.</p>
            @endif
        </div>
        <a href="{{ route('access.change') }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Changer mon code</a>
    </div>

    @if (session('status'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    @if (! $driver)
        <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800">Votre compte n'est pas encore relié à une fiche chauffeur. Contactez votre propriétaire.</p>
    @else
        <div class="grid gap-3 md:grid-cols-2">
            <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Mes informations</p>
                <p class="mt-2 text-lg font-semibold text-[#092849]">{{ $driver->fullName() }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ $driver->phone }} · {{ $driver->email ?: '—' }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ $driver->address }}, {{ $driver->city }}</p>
            </article>
            <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Véhicule affecté</p>
                <p class="mt-2 text-lg font-semibold text-[#14538C]">{{ $vehicle?->name() ?? 'Aucun' }}</p>
                <p class="mt-1 text-sm text-[#14538C]/80">{{ $vehicle?->plate ?? 'Pas d’affectation en cours' }}</p>
            </article>
        </div>

        <div class="flex items-center justify-between rounded-2xl border border-[#B7B7B7] bg-white p-3 shadow-sm">
            <button type="button" wire:click="previousMonth" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">← Précédent</button>
            <p class="text-base font-semibold text-slate-900">{{ $monthLabel }}</p>
            <button type="button" wire:click="nextMonth" @disabled(! $canGoNext) class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40">Suivant →</button>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Jours travaillés</p>
                <p class="mt-2 text-2xl font-semibold text-[#092849]">{{ $daysWorked }}</p>
            </article>
            <article class="rounded-2xl border border-[#B7D4F0] bg-[#E7F3FF] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Recettes</p>
                <p class="mt-2 text-2xl font-semibold text-[#14538C]">{{ $paid }}</p>
            </article>
            <article class="rounded-2xl border border-[#F0E0A8] bg-[#FFF2CC] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#7A5B00]">Ma part ({{ \App\Services\RevenueSplit::driverPercent() }} %)</p>
                <p class="mt-2 text-2xl font-semibold text-[#7A5B00]">{{ $bonus }}</p>
            </article>
            <article class="rounded-2xl border border-[#B7E0C4] bg-[#E5F7E9] p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#1F7A45]">Versements / primes</p>
                <p class="mt-2 text-lg font-semibold text-[#1F7A45]">{{ $remitted }}</p>
                <p class="mt-1 text-sm text-[#1F7A45]/80">Primes accordées : {{ $grantedBonus }}</p>
            </article>
        </div>

        <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
            <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">JOURNÉES PRISES EN COMPTE</div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[460px] border-collapse text-sm">
                    <thead>
                        <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                            <th class="border border-[#B7B7B7] px-3 py-3 text-left">Jour</th>
                            <th class="border border-[#B7B7B7] px-3 py-3 text-left">Véhicule</th>
                            <th class="border border-[#B7B7B7] px-3 py-3 text-right">Recette</th>
                            <th class="border border-[#B7B7B7] px-3 py-3 text-right">Ma part ({{ \App\Services\RevenueSplit::driverPercent() }} %)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($receipts as $receipt)
                            <tr class="bg-white">
                                <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5">{{ ucfirst($receipt->received_on->locale('fr')->isoFormat('ddd D MMM')) }}</td>
                                <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5">{{ $receipt->vehicle?->plate ?? '—' }}</td>
                                <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5 text-right">{{ \App\Services\RevenueSplit::money($receipt->amount) }}</td>
                                <td class="whitespace-nowrap border border-[#B7B7B7] px-3 py-2.5 text-right font-medium">{{ \App\Services\RevenueSplit::money($receipt->driver_share) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="border border-[#B7B7B7] px-4 py-10 text-center text-slate-500">Aucun jour travaillé enregistré pour ce mois.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="grid gap-5 lg:grid-cols-2">
            <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
                <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">VERSEMENTS EFFECTUÉS</div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <thead>
                            <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                                <th class="border border-[#B7B7B7] px-3 py-3 text-left">Date</th>
                                <th class="border border-[#B7B7B7] px-3 py-3 text-right">Montant</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($remittances as $remittance)
                                <tr>
                                    <td class="border border-[#B7B7B7] px-3 py-2.5">{{ $remittance->remitted_on->format('d/m/Y') }}</td>
                                    <td class="border border-[#B7B7B7] px-3 py-2.5 text-right">{{ \App\Services\RevenueSplit::money($remittance->amount) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="border border-[#B7B7B7] px-4 py-8 text-center text-slate-500">Aucun versement ce mois.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
                <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">PRIMES ACCORDÉES</div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <thead>
                            <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                                <th class="border border-[#B7B7B7] px-3 py-3 text-left">Date</th>
                                <th class="border border-[#B7B7B7] px-3 py-3 text-left">Motif</th>
                                <th class="border border-[#B7B7B7] px-3 py-3 text-right">Montant</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($bonuses as $granted)
                                <tr>
                                    <td class="border border-[#B7B7B7] px-3 py-2.5">{{ $granted->granted_on->format('d/m/Y') }}</td>
                                    <td class="border border-[#B7B7B7] px-3 py-2.5">{{ $granted->label ?: 'Prime' }}</td>
                                    <td class="border border-[#B7B7B7] px-3 py-2.5 text-right">{{ \App\Services\RevenueSplit::money($granted->amount) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="border border-[#B7B7B7] px-4 py-8 text-center text-slate-500">Aucune prime accordée ce mois.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
