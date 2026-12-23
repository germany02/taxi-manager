<?php

namespace App\Livewire\Finance;

use App\Enums\ExpenseCategory;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Services\FinanceSummary;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Report extends Component
{
    use WithFinancePeriod;

    public string $driverId = '';

    public string $vehicleId = '';

    public string $category = '';

    public function render(): View
    {
        $range = $this->range();
        $driverId = $this->driverId !== '' ? (int) $this->driverId : null;
        $vehicleId = $this->vehicleId !== '' ? (int) $this->vehicleId : null;
        $category = ExpenseCategory::tryFrom($this->category);
        $start = $range['from']->toDateString();
        $end = $range['to']->toDateString();

        return view('livewire.finance.report', [
            'summary' => FinanceSummary::between($range['from'], $range['to'], $driverId, $vehicleId, $category),
            'receipts' => FinanceSummary::receipts($start, $end, $driverId, $vehicleId)->get(),
            'remittances' => FinanceSummary::remittances($start, $end, $driverId, $vehicleId)->get(),
            'expenses' => FinanceSummary::expenses($start, $end, $driverId, $vehicleId, $category)->get(),
            'drivers' => Driver::query()->orderBy('last_name')->orderBy('first_name')->get(),
            'vehicles' => Vehicle::query()->orderBy('plate')->get(),
            'categories' => ExpenseCategory::cases(),
            'periodLabel' => $range['label'],
        ]);
    }
}
