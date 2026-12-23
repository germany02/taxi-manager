<?php

namespace App\Livewire\Finance;

use App\Models\Driver;
use App\Models\Receipt;
use App\Models\Vehicle;
use App\Services\FinanceSummary;
use App\Services\RevenueSplit;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Component;
use Livewire\WithPagination;

class ReceiptIndex extends Component
{
    use WithFinancePeriod;
    use WithPagination;

    public string $driverId = '';

    public string $vehicleId = '';

    public string $search = '';

    public string $status = '';

    public function mount(): void
    {
        $this->period = 'todate';
        $driver = request()->integer('chauffeur');
        $vehicle = request()->integer('vehicule');
        $this->driverId = $driver > 0 ? (string) $driver : '';
        $this->vehicleId = $vehicle > 0 ? (string) $vehicle : '';
    }

    public function updatedDriverId(): void
    {
        $this->resetPage();
    }

    public function updatedVehicleId(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatingPeriod(): void
    {
        $this->resetPage();
    }

    public function updatingFrom(): void
    {
        $this->resetPage();
    }

    public function updatingTo(): void
    {
        $this->resetPage();
    }

    public function filterStatus(string $status): void
    {
        $allowed = ['pending', 'uncollected', 'settled'];
        $this->status = $this->status === $status || ! in_array($status, $allowed, true) ? '' : $status;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->driverId = '';
        $this->vehicleId = '';
        $this->search = '';
        $this->status = '';
        $this->resetPage();
    }

    public function render(): View
    {
        $range = $this->range();
        $start = $range['from']->toDateString();
        $end = $range['to']->toDateString();
        $scope = $this->filteredReceipts($start, $end, false)->get();
        $rows = $this->applyStatus($this->filteredReceipts($start, $end)->get());
        $groups = $this->groupByDriver($rows);

        $amountCents = 0;
        $collectedCents = 0;
        $driverCents = 0;
        $ownerCents = 0;
        $pendingCents = 0;

        foreach ($rows as $receipt) {
            $amountCents += RevenueSplit::cents($receipt->amount);
            $collectedCents += RevenueSplit::cents($receipt->collected_amount ?? 0);
            $driverCents += RevenueSplit::cents($receipt->driver_share);
            $ownerCents += RevenueSplit::cents($receipt->owner_share);
            $pendingCents += RevenueSplit::cents($receipt->remainingToRemit());
        }

        $pendingCount = 0;
        $uncollectedCount = 0;
        $settledCount = 0;

        foreach ($scope as $receipt) {
            $remaining = RevenueSplit::cents($receipt->remainingToRemit());
            $collected = RevenueSplit::cents($receipt->collected_amount ?? 0);
            $amount = RevenueSplit::cents($receipt->amount);

            if ($remaining > 0) {
                $pendingCount++;
            } else {
                $settledCount++;
            }

            if ($collected < $amount) {
                $uncollectedCount++;
            }
        }

        return view('livewire.finance.receipts', [
            'groups' => $this->paginateRows($groups),
            'drivers' => Driver::query()->orderBy('last_name')->orderBy('first_name')->get(),
            'vehicles' => Vehicle::query()->orderBy('plate')->get(),
            'periodLabel' => $range['label'],
            'count' => $rows->count(),
            'dayCount' => $groups->sum('days'),
            'lineCount' => $groups->count(),
            'total' => RevenueSplit::fromCents($amountCents),
            'collectedTotal' => RevenueSplit::fromCents($collectedCents),
            'driverTotal' => RevenueSplit::fromCents($driverCents),
            'ownerTotal' => RevenueSplit::fromCents($ownerCents),
            'pendingTotal' => RevenueSplit::fromCents($pendingCents),
            'pendingCount' => $pendingCount,
            'uncollectedCount' => $uncollectedCount,
            'settledCount' => $settledCount,
            'filtersActive' => $this->driverId !== '' || $this->vehicleId !== '' || $this->search !== '' || $this->status !== '',
        ]);
    }

    /**
     * @return Builder<Receipt>
     */
    private function filteredReceipts(string $start, string $end, bool $withStatus = true): Builder
    {
        $driverId = $this->driverId !== '' ? (int) $this->driverId : null;
        $vehicleId = $this->vehicleId !== '' ? (int) $this->vehicleId : null;
        $search = trim($this->search);

        return FinanceSummary::receipts($start, $end, $driverId, $vehicleId)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->where('label', 'like', '%'.$search.'%')
                        ->orWhereHas('driver', function (Builder $driver) use ($search): void {
                            $driver->where('last_name', 'like', '%'.$search.'%')
                                ->orWhere('first_name', 'like', '%'.$search.'%');
                        })
                        ->orWhereHas('vehicle', function (Builder $vehicle) use ($search): void {
                            $vehicle->where('plate', 'like', '%'.$search.'%')
                                ->orWhere('brand', 'like', '%'.$search.'%')
                                ->orWhere('model', 'like', '%'.$search.'%');
                        });
                });
            })
            ->when($withStatus && $this->status === 'uncollected', fn (Builder $query) => $query->whereRaw(
                'amount > COALESCE((select sum(amount) from payments where payments.receipt_id = receipts.id), 0)'
            ));
    }

    /**
     * @param  Collection<int, Receipt>  $receipts
     * @return Collection<int, Receipt>
     */
    private function applyStatus(Collection $receipts): Collection
    {
        if ($this->status === 'pending') {
            return $receipts->filter(fn (Receipt $receipt): bool => RevenueSplit::cents($receipt->remainingToRemit()) > 0)->values();
        }

        if ($this->status === 'settled') {
            return $receipts->filter(fn (Receipt $receipt): bool => RevenueSplit::cents($receipt->remainingToRemit()) === 0)->values();
        }

        return $receipts;
    }

    /**
     * @param  Collection<int, Receipt>  $receipts
     * @return Collection<int, array{
     *     driver_id: int|null,
     *     driver_name: string,
     *     days: int,
     *     vehicles: string,
     *     amount: string,
     *     collected: string,
     *     driver_share: string,
     *     owner_share: string,
     *     remaining: string
     * }>
     */
    private function groupByDriver(Collection $receipts): Collection
    {
        return $receipts
            ->groupBy(fn (Receipt $receipt): string => (string) ($receipt->driver_id ?? 0))
            ->map(function (Collection $driverReceipts): ?array {
                $first = $driverReceipts->first();

                if (! $first instanceof Receipt) {
                    return null;
                }

                $amountCents = 0;
                $collectedCents = 0;
                $driverCents = 0;
                $ownerCents = 0;
                $remainingCents = 0;
                $days = [];
                $vehicles = [];

                foreach ($driverReceipts as $receipt) {
                    $amountCents += RevenueSplit::cents($receipt->amount);
                    $collectedCents += RevenueSplit::cents($receipt->collected_amount ?? 0);
                    $driverCents += RevenueSplit::cents($receipt->driver_share);
                    $ownerCents += RevenueSplit::cents($receipt->owner_share);
                    $remainingCents += RevenueSplit::cents($receipt->remainingToRemit());
                    $days[$receipt->received_on->toDateString()] = true;

                    if ($receipt->vehicle !== null) {
                        $vehicles[$receipt->vehicle->id] = $receipt->vehicle->name().' · '.$receipt->vehicle->plate;
                    }
                }

                return [
                    'driver_id' => $first->driver_id,
                    'driver_name' => $first->driver?->fullName() ?? 'Sans chauffeur',
                    'days' => count($days),
                    'vehicles' => $vehicles === [] ? '—' : implode(', ', array_values($vehicles)),
                    'amount' => RevenueSplit::fromCents($amountCents),
                    'collected' => RevenueSplit::fromCents($collectedCents),
                    'driver_share' => RevenueSplit::fromCents($driverCents),
                    'owner_share' => RevenueSplit::fromCents($ownerCents),
                    'remaining' => RevenueSplit::fromCents($remainingCents),
                ];
            })
            ->filter()
            ->sortBy('driver_name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /**
     * @param  Collection<int, array{
     *     driver_id: int|null,
     *     driver_name: string,
     *     days: int,
     *     vehicles: string,
     *     amount: string,
     *     collected: string,
     *     driver_share: string,
     *     owner_share: string,
     *     remaining: string
     * }>  $rows
     * @return LengthAwarePaginator<int, array{
     *     driver_id: int|null,
     *     driver_name: string,
     *     days: int,
     *     vehicles: string,
     *     amount: string,
     *     collected: string,
     *     driver_share: string,
     *     owner_share: string,
     *     remaining: string
     * }>
     */
    private function paginateRows(Collection $rows): LengthAwarePaginator
    {
        $page = $this->getPage();
        $perPage = 100;

        return new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()],
        );
    }
}
