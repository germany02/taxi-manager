<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Dépenses</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $periodLabel }} · toutes les dépenses sont à la charge du propriétaire et déduites de sa part.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            @include('livewire.finance.partials.nav')
            @if (auth()->user()?->canWriteFinance())
                <a href="{{ route('finance.expenses.create') }}" class="rounded-lg bg-[#163a6b] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#123056]">Nouvelle dépense</a>
            @endif
        </div>
    </div>

    @if (session('status'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    @include('livewire.finance.partials.period')

    <div class="grid gap-3 md:grid-cols-2">
        <article class="rounded-2xl border border-[#B7B7B7] bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total des dépenses</p>
            <p class="mt-2 text-2xl font-semibold text-[#092849]">{{ \App\Services\RevenueSplit::money($total) }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ $count }} dépense{{ $count > 1 ? 's' : '' }} sur la période</p>
        </article>
        <article class="rounded-2xl border border-[#F0C9C9] bg-[#FDECEC] p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#9E1B1B]">À la charge du propriétaire</p>
            <p class="mt-2 text-2xl font-semibold text-[#9E1B1B]">{{ \App\Services\RevenueSplit::money($ownerTotal) }}</p>
            <p class="mt-1 text-sm text-[#9E1B1B]/80">Déduit de la part propriétaire</p>
        </article>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm font-medium text-slate-700">Catégories</p>
            @if ($filtersActive)
                <button type="button" wire:click="resetFilters" class="text-sm font-medium text-[#2f6bff] hover:underline">Réinitialiser les filtres</button>
            @endif
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" wire:click="$set('category', '')" @class([
                'rounded-full px-3.5 py-1.5 text-sm font-medium',
                'bg-[#163a6b] text-white' => $category === '',
                'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $category !== '',
            ])>Toutes</button>
            @foreach ($categories as $item)
                <button type="button" wire:click="filterCategory('{{ $item->value }}')" @class([
                    'rounded-full px-3.5 py-1.5 text-sm font-medium',
                    'bg-[#163a6b] text-white' => $category === $item->value,
                    'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $category !== $item->value,
                ])>
                    {{ $item->label() }}
                    <span class="ml-1 text-xs opacity-80">{{ \App\Services\RevenueSplit::money(\App\Services\RevenueSplit::fromCents($byCategory[$item->value]['cents'])) }}</span>
                </button>
            @endforeach
        </div>

        <div class="mt-4 grid gap-3 md:grid-cols-2">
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
                <label for="search" class="mb-1.5 block text-sm font-medium text-slate-700">Motif</label>
                <input id="search" type="search" wire:model.live.debounce.300ms="search" placeholder="Carburant, pneu, garage…" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#14538C]">
            </div>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#B7B7B7] bg-white shadow-sm">
        <div class="bg-[#092849] px-4 py-3 text-center text-base font-semibold tracking-wide text-white">
            SUIVI DES DÉPENSES
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] border-collapse text-sm">
                <thead>
                    <tr class="bg-[#14538C] text-xs font-semibold uppercase tracking-wide text-white">
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Date</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Catégorie</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Véhicule</th>
                        <th class="border border-[#B7B7B7] bg-[#9E1B1B] px-3 py-3 text-right">Montant</th>
                        <th class="border border-[#B7B7B7] px-3 py-3 text-left">Motif / détail</th>
                        <th class="border border-[#B7B7B7] px-3 py-3"></th>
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
                            <td class="border border-[#B7B7B7] px-3 py-2.5 text-[#1D4ED8]">{{ $expense->label ?: '—' }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-2.5 text-right">
                                @if (auth()->user()?->canWriteFinance())
                                    <a href="{{ route('finance.expenses.edit', $expense) }}" class="font-medium text-[#14538C] hover:underline">Modifier</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="border border-[#B7B7B7] px-4 py-10 text-center text-slate-500">Aucune dépense ne correspond à ces filtres.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($count > 0)
                    <tfoot>
                        <tr class="bg-[#092849] text-sm font-semibold text-white">
                            <td class="border border-[#B7B7B7] px-3 py-3" colspan="3">Total filtré</td>
                            <td class="border border-[#B7B7B7] px-3 py-3 text-right">{{ \App\Services\RevenueSplit::money($total) }}</td>
                            <td class="border border-[#B7B7B7] px-3 py-3" colspan="2">{{ $count }} ligne{{ $count > 1 ? 's' : '' }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div>
        {{ $expenses->links() }}
    </div>
</div>
