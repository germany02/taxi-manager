<?php

namespace App\Services;

use App\Enums\ExpenseCategory;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\Remittance;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class FinanceSummary
{
    /**
     * @param  list<array{label: string, total: float}>  $expensesByCategory
     * @param  list<array{label: string, total: float}>  $expensesByVehicle
     * @param  list<array{label: string, total: float}>  $receiptsByDriver
     * @param  list<array{label: string, total: float}>  $receiptsByVehicle
     */
    public function __construct(
        public float $revenue,
        public float $collected,
        public float $driverShares,
        public float $ownerShares,
        public float $due,
        public float $remitted,
        public float $pending,
        public float $gap,
        public bool $missingDaily,
        public float $expenses,
        public float $ownerExpenses,
        public float $driverExpenses,
        public float $ownerNet,
        public array $expensesByCategory,
        public array $expensesByVehicle,
        public array $receiptsByDriver,
        public array $receiptsByVehicle,
    ) {}

    public static function between(
        CarbonInterface $from,
        CarbonInterface $to,
        ?int $driverId = null,
        ?int $vehicleId = null,
        ?ExpenseCategory $category = null,
    ): self {
        $start = $from->toDateString();
        $end = $to->toDateString();

        $receipts = self::receipts($start, $end, $driverId, $vehicleId)->get();
        $expenseRows = self::expenses($start, $end, $driverId, $vehicleId, $category)->with('vehicle')->get();

        $revenue = self::sum($receipts, 'amount');
        $driverShares = self::sum($receipts, 'driver_share');
        $ownerShares = self::sum($receipts, 'owner_share');
        $collected = (float) Payment::query()
            ->whereIn('receipt_id', $receipts->modelKeys())
            ->sum('amount');
        $remitted = (float) self::remittances($start, $end, $driverId, $vehicleId)->sum('amount');

        $dueCents = 0;
        $pendingCents = 0;

        foreach ($receipts as $receipt) {
            $dueCents += RevenueSplit::cents($receipt->owner_share);
            $pendingCents += RevenueSplit::cents($receipt->remainingToRemit());
        }

        $ownerExpenses = self::sum($expenseRows, 'amount');

        return new self(
            revenue: $revenue,
            collected: $collected,
            driverShares: $driverShares,
            ownerShares: $ownerShares,
            due: (float) RevenueSplit::fromCents($dueCents),
            remitted: $remitted,
            pending: (float) RevenueSplit::fromCents($pendingCents),
            gap: $remitted - (float) RevenueSplit::fromCents($dueCents),
            missingDaily: false,
            expenses: $ownerExpenses,
            ownerExpenses: $ownerExpenses,
            driverExpenses: 0.0,
            ownerNet: $ownerShares - $ownerExpenses,
            expensesByCategory: self::grouped($expenseRows, fn (Expense $expense): string => $expense->category->label()),
            expensesByVehicle: self::grouped($expenseRows, fn (Expense $expense): string => $expense->vehicle instanceof Vehicle
                ? $expense->vehicle->name().' · '.$expense->vehicle->plate
                : 'Sans véhicule'),
            receiptsByDriver: self::groupedReceipts($receipts, fn (Receipt $receipt): string => $receipt->driver?->fullName() ?? 'Sans chauffeur'),
            receiptsByVehicle: self::groupedReceipts($receipts, fn (Receipt $receipt): string => $receipt->vehicle instanceof Vehicle
                ? $receipt->vehicle->name().' · '.$receipt->vehicle->plate
                : 'Sans véhicule'),
        );
    }

    /**
     * @return Builder<Receipt>
     */
    public static function receipts(string $start, string $end, ?int $driverId, ?int $vehicleId): Builder
    {
        [$start, $end] = self::span($start, $end);

        return Receipt::query()
            ->with(['driver', 'vehicle'])
            ->withSum('remittances as remitted_amount', 'amount')
            ->withSum('payments as collected_amount', 'amount')
            ->whereBetween('received_on', [$start, $end])
            ->when($driverId !== null, fn (Builder $query) => $query->where('driver_id', $driverId))
            ->when($vehicleId !== null, fn (Builder $query) => $query->where('vehicle_id', $vehicleId))
            ->orderByDesc('received_on')
            ->orderByDesc('id');
    }

    /**
     * @return Builder<Remittance>
     */
    public static function remittances(string $start, string $end, ?int $driverId, ?int $vehicleId): Builder
    {
        [$start, $end] = self::span($start, $end);

        return Remittance::query()
            ->with(['driver', 'vehicle', 'receipt'])
            ->whereBetween('remitted_on', [$start, $end])
            ->when($driverId !== null, fn (Builder $query) => $query->where('driver_id', $driverId))
            ->when($vehicleId !== null, fn (Builder $query) => $query->where('vehicle_id', $vehicleId))
            ->orderByDesc('remitted_on')
            ->orderByDesc('id');
    }

    /**
     * @return Builder<Expense>
     */
    public static function expenses(string $start, string $end, ?int $driverId, ?int $vehicleId, ?ExpenseCategory $category): Builder
    {
        [$start, $end] = self::span($start, $end);

        return Expense::query()
            ->with('vehicle')
            ->whereBetween('spent_on', [$start, $end])
            ->when($vehicleId !== null, fn (Builder $query) => $query->where('vehicle_id', $vehicleId))
            ->when($category instanceof ExpenseCategory, fn (Builder $query) => $query->where('category', $category->value))
            ->when($driverId !== null, function (Builder $query) use ($driverId, $start, $end): void {
                $vehicleIds = Receipt::query()
                    ->whereBetween('received_on', [$start, $end])
                    ->where('driver_id', $driverId)
                    ->whereNotNull('vehicle_id')
                    ->pluck('vehicle_id');

                $query->whereIn('vehicle_id', $vehicleIds);
            })
            ->orderByDesc('spent_on')
            ->orderByDesc('id');
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function span(string $start, string $end): array
    {
        return [
            CarbonImmutable::parse($start)->startOfDay()->toDateTimeString(),
            CarbonImmutable::parse($end)->endOfDay()->toDateTimeString(),
        ];
    }

    /**
     * @param  iterable<int, Model>  $rows
     */
    private static function sum(iterable $rows, string $attribute): float
    {
        $total = 0.0;

        foreach ($rows as $row) {
            $total += (float) $row->getAttribute($attribute);
        }

        return $total;
    }

    /**
     * @param  iterable<int, Expense>  $rows
     * @param  callable(Expense): string  $label
     * @return list<array{label: string, total: float}>
     */
    private static function grouped(iterable $rows, callable $label): array
    {
        $groups = [];

        foreach ($rows as $expense) {
            $name = $label($expense);
            $groups[$name] = ($groups[$name] ?? 0) + (float) $expense->amount;
        }

        $result = [];

        foreach ($groups as $name => $total) {
            $result[] = ['label' => $name, 'total' => $total];
        }

        return $result;
    }

    /**
     * @param  iterable<int, Receipt>  $receipts
     * @param  callable(Receipt): string  $label
     * @return list<array{label: string, total: float}>
     */
    private static function groupedReceipts(iterable $receipts, callable $label): array
    {
        $groups = [];

        foreach ($receipts as $receipt) {
            $name = $label($receipt);
            $groups[$name] = ($groups[$name] ?? 0) + (float) $receipt->amount;
        }

        $result = [];

        foreach ($groups as $name => $total) {
            $result[] = ['label' => $name, 'total' => $total];
        }

        return $result;
    }
}
