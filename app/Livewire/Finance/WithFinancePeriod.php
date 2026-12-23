<?php

namespace App\Livewire\Finance;

use App\Services\DashboardPeriod;
use Carbon\CarbonInterface;
use InvalidArgumentException;

trait WithFinancePeriod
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

    /**
     * @return array{from: CarbonInterface, to: CarbonInterface, label: string}
     */
    protected function range(): array
    {
        try {
            return DashboardPeriod::resolve($this->period, $this->from, $this->to);
        } catch (InvalidArgumentException) {
            return DashboardPeriod::resolve('month', '', '');
        }
    }

    protected function syncRangeError(): void
    {
        $this->rangeError = $this->period === 'custom' && $this->from !== '' && $this->to !== '' && $this->from > $this->to
            ? 'La date de fin doit être postérieure ou égale à la date de début.'
            : null;
    }
}
