@php
    $collected = $receipt->payments->sum('amount');
    $remitted = $receipt->driver_id && $receipt->vehicle_id
        ? \App\Services\RemittanceLedger::paidOn($receipt->driver_id, $receipt->vehicle_id, $receipt->received_on->toDateString())
        : $receipt->remittances->sum('amount');
    $remaining = $receipt->remainingToRemit();
@endphp

<div class="mx-auto max-w-4xl space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <a href="{{ route('finance.receipts') }}" class="text-sm font-medium text-[#14538C] hover:underline">Retour aux recettes</a>
            <h1 class="mt-2 text-2xl font-semibold text-slate-900">Recette du {{ $receipt->received_on->locale('fr')->isoFormat('D MMMM YYYY') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $receipt->driver?->fullName() }} · {{ $receipt->vehicle?->name() }} · {{ $receipt->vehicle?->plate }}</p>
        </div>
        @if (auth()->user()?->canWriteFinance())
            <a href="{{ route('finance.receipts.edit', $receipt) }}" class="rounded-lg bg-[#163a6b] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Modifier</a>
        @endif
    </div>

    @if (session('status'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-5 py-3 text-center text-base font-semibold tracking-wide text-white">
            DÉTAIL DE LA RECETTE
        </div>
        <div class="grid gap-3 p-5 sm:grid-cols-2 xl:grid-cols-3">
            <article class="rounded-xl border border-[#B7D4F0] bg-[#E7F3FF] p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Recette</p>
                <p class="mt-1 text-lg font-semibold text-[#14538C]">{{ \App\Services\RevenueSplit::money($receipt->amount) }}</p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Encaissé</p>
                <p class="mt-1 text-lg font-semibold text-slate-900">{{ \App\Services\RevenueSplit::money($collected) }}</p>
            </article>
            <article class="rounded-xl border border-[#E6D7A2] bg-[#FFF2CC] p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#7A5B00]">Chauffeur {{ \App\Services\RevenueSplit::driverPercent() }} %</p>
                <p class="mt-1 text-lg font-semibold text-[#7A5B00]">{{ \App\Services\RevenueSplit::money($receipt->driver_share) }}</p>
            </article>
            <article class="rounded-xl border border-[#B7D4F0] bg-[#E7F3FF] p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#14538C]">Propriétaire {{ \App\Services\RevenueSplit::ownerPercent() }} %</p>
                <p class="mt-1 text-lg font-semibold text-[#14538C]">{{ \App\Services\RevenueSplit::money($receipt->owner_share) }}</p>
            </article>
            @if (auth()->user()?->canViewRemittances())
            <article class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Déjà versé</p>
                <p class="mt-1 text-lg font-semibold text-slate-900">{{ \App\Services\RevenueSplit::money($remitted) }}</p>
            </article>
            <article @class([
                'rounded-xl border p-4',
                'border-[#B7E0C4] bg-[#E5F7E9]' => \App\Services\RevenueSplit::cents($remaining) === 0,
                'border-[#F0C9C9] bg-[#FDECEC]' => \App\Services\RevenueSplit::cents($remaining) > 0,
            ])>
                <p @class([
                    'text-xs font-semibold uppercase tracking-wide',
                    'text-[#1F7A45]' => \App\Services\RevenueSplit::cents($remaining) === 0,
                    'text-[#9E1B1B]' => \App\Services\RevenueSplit::cents($remaining) > 0,
                ])>Reste à verser</p>
                <p @class([
                    'mt-1 text-lg font-semibold',
                    'text-[#1F7A45]' => \App\Services\RevenueSplit::cents($remaining) === 0,
                    'text-[#9E1B1B]' => \App\Services\RevenueSplit::cents($remaining) > 0,
                ])>{{ \App\Services\RevenueSplit::money($remaining) }}</p>
            </article>
            @endif
        </div>
        @if ($receipt->label)
            <p class="border-t border-[#B7B7B7] px-5 py-3 text-sm text-[#1D4ED8]">{{ $receipt->label }}</p>
        @endif
    </div>

    <section class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#14538C] px-4 py-3 text-sm font-semibold tracking-wide text-white">Paiements</div>
        <table class="w-full border-collapse text-sm">
            <thead>
                <tr class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <th class="border border-[#B7B7B7] px-3 py-2 text-left">Mode</th>
                    <th class="border border-[#B7B7B7] px-3 py-2 text-left">Date</th>
                    <th class="border border-[#B7B7B7] px-3 py-2 text-right">Montant</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($receipt->payments as $payment)
                    <tr>
                        <td class="border border-[#B7B7B7] px-3 py-2.5">{{ $payment->method->label() }}</td>
                        <td class="border border-[#B7B7B7] px-3 py-2.5">{{ $payment->paid_on->format('d/m/Y') }}</td>
                        <td class="border border-[#B7B7B7] px-3 py-2.5 text-right font-medium">{{ \App\Services\RevenueSplit::money($payment->amount) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="border border-[#B7B7B7] px-4 py-6 text-center text-slate-500">Aucun paiement enregistré.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    @if (auth()->user()?->canViewRemittances())
    <section class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="flex items-center justify-between gap-3 bg-[#14538C] px-4 py-3 text-sm font-semibold tracking-wide text-white">
            <span>Versements</span>
            @if ((float) $remaining > 0 && auth()->user()?->canWriteFinance())
                <a href="{{ route('finance.remittances.create', ['recette' => $receipt->id]) }}" class="font-medium text-white underline">Enregistrer un versement</a>
            @endif
        </div>
        <table class="w-full border-collapse text-sm">
            <thead>
                <tr class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <th class="border border-[#B7B7B7] px-3 py-2 text-left">Date</th>
                    <th class="border border-[#B7B7B7] px-3 py-2 text-left">Note</th>
                    <th class="border border-[#B7B7B7] px-3 py-2 text-right">Montant</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($receipt->remittances as $remittance)
                    <tr>
                        <td class="border border-[#B7B7B7] px-3 py-2.5">{{ $remittance->remitted_on->format('d/m/Y') }}</td>
                        <td class="border border-[#B7B7B7] px-3 py-2.5 text-[#1D4ED8]">{{ $remittance->label ?: '—' }}</td>
                        <td class="border border-[#B7B7B7] px-3 py-2.5 text-right font-medium">{{ \App\Services\RevenueSplit::money($remittance->amount) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="border border-[#B7B7B7] px-4 py-6 text-center text-slate-500">Aucun versement pour cette recette.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>
    @endif
</div>
