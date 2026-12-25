<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        h2 { font-size: 14px; margin: 18px 0 8px; }
        p { color: #64748b; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border-bottom: 1px solid #e2e8f0; text-align: left; padding: 6px 4px; }
        th { color: #64748b; font-weight: 600; }
        .cards td { border: 1px solid #e2e8f0; width: 25%; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <h1>Rapport financier</h1>
    <p>{{ $periodLabel }}</p>

    <h2>Recettes clients</h2>
    <table class="cards">
        <tr>
            <td>Chiffre d'affaires<br><strong>{{ \App\Services\RevenueSplit::money($summary->revenue) }}</strong></td>
            <td>Encaissé<br><strong>{{ \App\Services\RevenueSplit::money($summary->collected) }}</strong></td>
            <td>Parts chauffeurs<br><strong>{{ \App\Services\RevenueSplit::money($summary->driverShares) }}</strong></td>
            <td>Parts propriétaires<br><strong>{{ \App\Services\RevenueSplit::money($summary->ownerShares) }}</strong></td>
        </tr>
    </table>

    <h2>Versements au propriétaire</h2>
    <table class="cards">
        <tr>
            <td>À verser ({{ \App\Services\RevenueSplit::ownerPercent() }} %)<br><strong>{{ \App\Services\RevenueSplit::money($summary->due) }}</strong></td>
            <td>Total versé<br><strong>{{ \App\Services\RevenueSplit::money($summary->remitted) }}</strong></td>
            <td>Reste à verser<br><strong>{{ \App\Services\RevenueSplit::money($summary->pending) }}</strong></td>
            <td>Écart versé / attendu<br><strong>{{ \App\Services\RevenueSplit::money($summary->gap) }}</strong></td>
        </tr>
    </table>

    <h2>Dépenses</h2>
    <table class="cards">
        <tr>
            <td>Dépenses totales<br><strong>{{ \App\Services\RevenueSplit::money($summary->expenses) }}</strong></td>
            <td>Dépenses du propriétaire<br><strong>{{ \App\Services\RevenueSplit::money($summary->ownerExpenses) }}</strong></td>
            <td>Part brute propriétaire<br><strong>{{ \App\Services\RevenueSplit::money($summary->ownerShares) }}</strong></td>
            <td>Part nette restante<br><strong>{{ \App\Services\RevenueSplit::money($summary->ownerNet) }}</strong></td>
        </tr>
    </table>

    <h2>Recettes</h2>
    <table>
        <tr><th>Date</th><th>Chauffeur</th><th>Véhicule</th><th class="right">Montant</th><th class="right">Encaissé</th><th class="right">{{ \App\Services\RevenueSplit::driverPercent() }} %</th><th class="right">{{ \App\Services\RevenueSplit::ownerPercent() }} %</th></tr>
        @foreach ($receipts as $receipt)
            <tr>
                <td>{{ $receipt->received_on->format('d/m/Y') }}</td>
                <td>{{ $receipt->driver?->fullName() }}</td>
                <td>{{ $receipt->vehicle?->plate }}</td>
                <td class="right">{{ \App\Services\RevenueSplit::money($receipt->amount) }}</td>
                <td class="right">{{ \App\Services\RevenueSplit::money($receipt->collected_amount ?? 0) }}</td>
                <td class="right">{{ \App\Services\RevenueSplit::money($receipt->driver_share) }}</td>
                <td class="right">{{ \App\Services\RevenueSplit::money($receipt->owner_share) }}</td>
            </tr>
        @endforeach
    </table>

    <h2>Versements</h2>
    <table>
        <tr><th>Date</th><th>Chauffeur</th><th>Véhicule</th><th class="right">Montant versé</th><th>Note</th></tr>
        @foreach ($remittances as $remittance)
            <tr>
                <td>{{ $remittance->remitted_on->format('d/m/Y') }}</td>
                <td>{{ $remittance->driver?->fullName() }}</td>
                <td>{{ $remittance->vehicle?->plate }}</td>
                <td class="right">{{ \App\Services\RevenueSplit::money($remittance->amount) }}</td>
                <td>{{ $remittance->label ?: '—' }}</td>
            </tr>
        @endforeach
    </table>

    <h2>Dépenses</h2>
    <table>
        <tr><th>Date</th><th>Catégorie</th><th>Véhicule</th><th class="right">Montant</th></tr>
        @foreach ($expenses as $expense)
            <tr>
                <td>{{ $expense->spent_on->format('d/m/Y') }}</td>
                <td>{{ $expense->category->label() }}</td>
                <td>{{ $expense->vehicle?->plate }}</td>
                <td class="right">{{ \App\Services\RevenueSplit::money($expense->amount) }}</td>
            </tr>
        @endforeach
    </table>
</body>
</html>
