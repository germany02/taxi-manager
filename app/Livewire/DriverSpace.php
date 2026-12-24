<?php

namespace App\Livewire;

use App\Models\Driver;
use App\Models\DriverBonus;
use App\Models\Receipt;
use App\Models\Remittance;
use App\Models\User;
use App\Services\RevenueSplit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Espace personnel du chauffeur : jours travaillés, part et primes.
 * Le chauffeur ne voit que ses propres données, jamais celles du propriétaire.
 */
class DriverSpace extends Component
{
    public string $month = '';

    public function mount(): void
    {
        $this->month = now()->format('Y-m');
    }

    public function previousMonth(): void
    {
        $this->month = $this->start()->subMonth()->format('Y-m');
    }

    public function nextMonth(): void
    {
        if ($this->canGoNext()) {
            $this->month = $this->start()->addMonth()->format('Y-m');
        }
    }

    public function render(): View
    {
        $user = auth()->user();
        $driver = $user instanceof User ? $user->driver : null;

        $vehicle = null;

        if ($driver instanceof Driver) {
            $driver->load(['assignments' => fn ($query) => $query->whereNull('ended_on')->with('vehicle')]);
            $vehicle = $driver->assignments->first()?->vehicle;
        }

        $data = [
            'driver' => $driver,
            'vehicle' => $vehicle,
            'monthLabel' => ucfirst($this->start()->locale('fr')->isoFormat('MMMM YYYY')),
            'canGoNext' => $this->canGoNext(),
            'receipts' => collect(),
            'remittances' => collect(),
            'bonuses' => collect(),
            'daysWorked' => 0,
            'paid' => RevenueSplit::money(0),
            'bonus' => RevenueSplit::money(0),
            'grantedBonus' => RevenueSplit::money(0),
            'remitted' => RevenueSplit::money(0),
        ];

        if (! $driver instanceof Driver) {
            return view('livewire.driver-space', $data);
        }

        $start = $this->start()->toDateString();
        $end = $this->start()->endOfMonth()->toDateString();

        $receipts = Receipt::query()
            ->with('vehicle')
            ->where('driver_id', $driver->id)
            ->whereDate('received_on', '>=', $start)
            ->whereDate('received_on', '<=', $end)
            ->orderBy('received_on')
            ->get();

        $remittances = Remittance::query()
            ->with('vehicle')
            ->where('driver_id', $driver->id)
            ->whereDate('remitted_on', '>=', $start)
            ->whereDate('remitted_on', '<=', $end)
            ->orderBy('remitted_on')
            ->get();

        $bonuses = DriverBonus::query()
            ->where('driver_id', $driver->id)
            ->whereDate('granted_on', '>=', $start)
            ->whereDate('granted_on', '<=', $end)
            ->orderBy('granted_on')
            ->get();

        $paidCents = $receipts->sum(fn (Receipt $receipt): int => RevenueSplit::cents($receipt->amount));
        $bonusCents = $receipts->sum(fn (Receipt $receipt): int => RevenueSplit::cents($receipt->driver_share));
        $grantedCents = $bonuses->sum(fn (DriverBonus $bonus): int => RevenueSplit::cents($bonus->amount));
        $remittedCents = $remittances->sum(fn (Remittance $remittance): int => RevenueSplit::cents($remittance->amount));

        return view('livewire.driver-space', [
            ...$data,
            'receipts' => $receipts,
            'remittances' => $remittances,
            'bonuses' => $bonuses,
            'daysWorked' => $receipts->map(fn (Receipt $receipt): string => $receipt->received_on->toDateString())->unique()->count(),
            'paid' => RevenueSplit::money(RevenueSplit::fromCents($paidCents)),
            'bonus' => RevenueSplit::money(RevenueSplit::fromCents($bonusCents)),
            'grantedBonus' => RevenueSplit::money(RevenueSplit::fromCents($grantedCents)),
            'remitted' => RevenueSplit::money(RevenueSplit::fromCents($remittedCents)),
        ]);
    }

    private function start(): CarbonInterface
    {
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month) === 1 ? $this->month : now()->format('Y-m');

        $start = CarbonImmutable::createFromFormat('!Y-m', $month);

        return $start instanceof CarbonImmutable ? $start : now()->startOfMonth();
    }

    private function canGoNext(): bool
    {
        return $this->start()->addMonth()->lessThanOrEqualTo(now()->startOfMonth());
    }
}
