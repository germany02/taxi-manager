<div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
    <div class="grid gap-3 md:grid-cols-[14rem_1fr]">
        <div>
            <label for="period" class="mb-1.5 block text-sm font-medium text-slate-700">Période</label>
            <select id="period" wire:model.live="period" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
                <option value="today">Aujourd'hui</option>
                <option value="week">Cette semaine</option>
                <option value="month">Ce mois</option>
                <option value="todate">Jusqu’à aujourd’hui</option>
                <option value="quarter">Ce trimestre</option>
                <option value="year">Cette année</option>
                <option value="custom">Période personnalisée</option>
            </select>
        </div>
        @if ($period === 'custom')
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="from" class="mb-1.5 block text-sm font-medium text-slate-700">Du</label>
                    <input id="from" type="date" wire:model.live="from" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
                </div>
                <div>
                    <label for="to" class="mb-1.5 block text-sm font-medium text-slate-700">Au</label>
                    <input id="to" type="date" wire:model.live="to" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-[#2f6bff] focus:ring-2 focus:ring-[#2f6bff]/20">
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
    @endif
</div>
