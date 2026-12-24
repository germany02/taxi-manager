<?php

namespace App\Livewire\Finance;

use App\Models\Driver;
use App\Models\Vehicle;
use App\Services\FinanceSummary;
use App\Services\RemittanceLedger;
use App\Services\RevenueSplit;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class RemittanceIndex extends Component
{
    use WithFinancePeriod;
    use WithPagination;

    public string $driverId = '';

    public string $vehicleId = '';

    public function mount(): void
    {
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

    public function render(): View
    {
        $range = $this->range();
        $start = $range['from']->toDateString();
        $end = $range['to']->toDateString();
        $driverId = $this->driverId !== '' ? (int) $this->driverId : null;
        $vehicleId = $this->vehicleId !== '' ? (int) $this->vehicleId : null;
        $days = array_values(array_filter(
            RemittanceLedger::days($start, $end, $driverId, $vehicleId),
            fn (array $day): bool => RevenueSplit::cents($day['receipt']) > 0 || RevenueSplit::cents($day['paid']) > 0,
        ));
        $showDays = $range['from']->diffInDays($range['to']) <= 31;

        $dueCents = 0;
        $remainingCents = 0;
        $paidCents = 0;

        foreach ($days as $day) {
            $dueCents += RevenueSplit::cents($day['due']);
            $remainingCents += RevenueSplit::cents($day['remaining']);
            $paidCents += RevenueSplit::cents($day['paid']);
        }

        $history = FinanceSummary::remittances($start, $end, $driverId, $vehicleId);
        $historyTotal = RevenueSplit::fromCents(
            (int) $history->clone()->get()->sum(fn ($remittance): int => RevenueSplit::cents($remittance->amount))
        );

        return view('livewire.finance.remittances', [
            'days' => $showDays ? $days : [],
            'showDays' => $showDays,
            'remittances' => $history->paginate(12),
            'drivers' => Driver::query()->orderBy('last_name')->orderBy('first_name')->get(),
            'vehicles' => Vehicle::query()->orderBy('plate')->get(),
            'periodLabel' => $range['label'],
            'dueTotal' => RevenueSplit::fromCents($dueCents),
            'paidTotal' => $historyTotal,
            'remainingTotal' => RevenueSplit::fromCents($remainingCents),
            'gapTotal' => RevenueSplit::fromCents($paidCents - $dueCents),
        ]);
    }
}
