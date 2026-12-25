<nav class="flex flex-wrap gap-2">
    @foreach ([
        'finance' => ['label' => 'Synthèse', 'visible' => auth()->user()?->canViewFinance()],
        'finance.receipts.daily' => ['label' => 'Saisie', 'visible' => auth()->user()?->canWriteFinance()],
        'finance.receipts' => ['label' => 'Recettes', 'visible' => auth()->user()?->canViewReceipts()],
        'finance.remittances' => ['label' => 'Versements', 'visible' => auth()->user()?->canViewRemittances()],
        'finance.expenses' => ['label' => 'Dépenses', 'visible' => auth()->user()?->canViewExpenses()],
        'finance.report' => ['label' => 'Rapport', 'visible' => auth()->user()?->canViewReports()],
    ] as $name => $item)
        @continue(! $item['visible'])
        <a href="{{ route($name) }}" @class([
            'rounded-full px-3.5 py-1.5 text-sm font-medium',
            'bg-[#163a6b] text-white' => request()->routeIs($name),
            'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => ! request()->routeIs($name),
        ])>{{ $item['label'] }}</a>
    @endforeach
</nav>
