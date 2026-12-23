<?php

namespace App\Livewire\Finance;

use App\Services\FinanceSummary;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Overview extends Component
{
    use WithFinancePeriod;

    public function render(): View
    {
        $range = $this->range();

        return view('livewire.finance.overview', [
            'summary' => FinanceSummary::between($range['from'], $range['to']),
            'periodLabel' => $range['label'],
        ]);
    }
}
