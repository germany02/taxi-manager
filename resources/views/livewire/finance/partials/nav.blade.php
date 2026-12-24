<nav class="flex flex-wrap gap-2">
    @foreach ([
        'finance' => 'Synthèse',
        ...(! auth()->user()?->canWriteFinance() ? [] : ['finance.receipts.daily' => 'Saisie']),
        'finance.receipts' => 'Recettes',
        'finance.remittances' => 'Versements',
        'finance.expenses' => 'Dépenses',
        'finance.report' => 'Rapport',
    ] as $name => $label)
        <a href="{{ route($name) }}" @class([
            'rounded-full px-3.5 py-1.5 text-sm font-medium',
            'bg-[#163a6b] text-white' => request()->routeIs($name),
            'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => ! request()->routeIs($name),
        ])>{{ $label }}</a>
    @endforeach
</nav>
