<?php

namespace App\Http\Controllers\Finance;

use App\Enums\ExpenseCategory;
use App\Models\Expense;
use App\Models\Receipt;
use App\Models\Remittance;
use App\Services\DashboardPeriod;
use App\Services\FinanceSummary;
use App\Services\RevenueSplit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class ReportExportController
{
    public function __invoke(Request $request): Response
    {
        $period = (string) $request->query('period', 'month');

        try {
            $range = DashboardPeriod::resolve(
                $period,
                (string) $request->query('from', ''),
                (string) $request->query('to', ''),
            );
        } catch (InvalidArgumentException) {
            return redirect()->route('finance.report')->with('status', 'La période demandée est invalide.');
        }

        $driverId = $request->integer('chauffeur');
        $vehicleId = $request->integer('vehicule');
        $category = ExpenseCategory::tryFrom((string) $request->query('categorie', ''));
        $start = $range['from']->toDateString();
        $end = $range['to']->toDateString();
        $driver = $driverId > 0 ? $driverId : null;
        $vehicle = $vehicleId > 0 ? $vehicleId : null;

        $data = [
            'summary' => FinanceSummary::between($range['from'], $range['to'], $driver, $vehicle, $category),
            'receipts' => FinanceSummary::receipts($start, $end, $driver, $vehicle)->get(),
            'remittances' => FinanceSummary::remittances($start, $end, $driver, $vehicle)->get(),
            'expenses' => FinanceSummary::expenses($start, $end, $driver, $vehicle, $category)->get(),
            'periodLabel' => $range['label'],
        ];

        return match ($request->query('format')) {
            'pdf' => Pdf::loadView('finance.pdf', $data)->download('rapport-financier.pdf'),
            'xlsx' => $this->spreadsheet($data),
            default => abort(404),
        };
    }

    /**
     * @param  array{summary: FinanceSummary, receipts: Collection<int, Receipt>, remittances: Collection<int, Remittance>, expenses: Collection<int, Expense>, periodLabel: string}  $data
     */
    private function spreadsheet(array $data): BinaryFileResponse
    {
        $book = new Spreadsheet;
        $summary = $book->getActiveSheet();
        $summary->setTitle('Synthèse');
        $rows = [
            ['Rapport financier', $data['periodLabel']],
            ['Chiffre d\'affaires', RevenueSplit::money($data['summary']->revenue)],
            ['Sommes encaissées', RevenueSplit::money($data['summary']->collected)],
            ['Parts chauffeurs', RevenueSplit::money($data['summary']->driverShares)],
            ['Parts propriétaires', RevenueSplit::money($data['summary']->ownerShares)],
            ['À verser ('.RevenueSplit::ownerPercent().' %)', RevenueSplit::money($data['summary']->due)],
            ['Total versé', RevenueSplit::money($data['summary']->remitted)],
            ['Reste à verser', RevenueSplit::money($data['summary']->pending)],
            ['Écart versé / attendu', RevenueSplit::money($data['summary']->gap)],
            ['Dépenses', RevenueSplit::money($data['summary']->expenses)],
            ['Dépenses du propriétaire', RevenueSplit::money($data['summary']->ownerExpenses)],
            ['Part nette restante', RevenueSplit::money($data['summary']->ownerNet)],
        ];

        foreach ($rows as $index => $row) {
            $summary->fromArray($row, null, 'A'.($index + 1));
        }

        $receipts = $book->createSheet();
        $receipts->setTitle('Recettes');
        $receipts->fromArray(['Date', 'Chauffeur', 'Véhicule', 'Montant', 'Encaissé', 'Part chauffeur', 'Part propriétaire'], null, 'A1');
        $line = 2;

        foreach ($data['receipts'] as $receipt) {
            $receipts->fromArray([
                $receipt->received_on->format('d/m/Y'),
                $receipt->driver?->fullName(),
                $receipt->vehicle?->plate,
                RevenueSplit::money($receipt->amount),
                RevenueSplit::money($receipt->collected_amount ?? 0),
                RevenueSplit::money($receipt->driver_share),
                RevenueSplit::money($receipt->owner_share),
            ], null, 'A'.$line);
            $line++;
        }

        $remittances = $book->createSheet();
        $remittances->setTitle('Versements');
        $remittances->fromArray(['Date', 'Chauffeur', 'Véhicule', 'Montant versé', 'Note'], null, 'A1');
        $line = 2;

        foreach ($data['remittances'] as $remittance) {
            $remittances->fromArray([
                $remittance->remitted_on->format('d/m/Y'),
                $remittance->driver?->fullName(),
                $remittance->vehicle?->plate,
                RevenueSplit::money($remittance->amount),
                $remittance->label ?: '—',
            ], null, 'A'.$line);
            $line++;
        }

        $expenses = $book->createSheet();
        $expenses->setTitle('Dépenses');
        $expenses->fromArray(['Date', 'Catégorie', 'Véhicule', 'Montant'], null, 'A1');
        $line = 2;

        foreach ($data['expenses'] as $expense) {
            $expenses->fromArray([
                $expense->spent_on->format('d/m/Y'),
                $expense->category->label(),
                $expense->vehicle?->plate,
                RevenueSplit::money($expense->amount),
            ], null, 'A'.$line);
            $line++;
        }

        $path = storage_path('app/rapport-financier.xlsx');
        (new Xlsx($book))->save($path);

        return response()->download($path, 'rapport-financier.xlsx')->deleteFileAfterSend();
    }
}
