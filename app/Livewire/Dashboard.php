<?php

namespace App\Livewire;

use App\Services\AlertCenter;
use App\Services\DashboardMetrics;
use App\Services\DashboardPeriod;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Component;

class Dashboard extends Component
{
    public string $period = 'month';

    public string $from = '';

    public string $to = '';

    public ?string $rangeError = null;

    public function updatedPeriod(): void
    {
        if ($this->period === 'custom' && ($this->from === '' || $this->to === '')) {
            $this->from = now()->startOfMonth()->toDateString();
            $this->to = now()->toDateString();
        }

        $this->syncRangeError();
    }

    public function updatedFrom(): void
    {
        $this->syncRangeError();
    }

    public function updatedTo(): void
    {
        $this->syncRangeError();
    }

    public function render(): View
    {
        AlertCenter::syncCurrentUser();

        try {
            $range = DashboardPeriod::resolve($this->period, $this->from, $this->to);
        } catch (InvalidArgumentException) {
            $range = DashboardPeriod::resolve('month', '', '');
        }

        return view('livewire.dashboard', [
            'metrics' => DashboardMetrics::between($range['from'], $range['to']),
            'periodLabel' => $range['label'],
        ]);
    }

    private function syncRangeError(): void
    {
        $this->rangeError = $this->period === 'custom' && $this->from !== '' && $this->to !== '' && $this->from > $this->to
            ? 'La date de fin doit être postérieure ou égale à la date de début.'
            : null;
    }
}
