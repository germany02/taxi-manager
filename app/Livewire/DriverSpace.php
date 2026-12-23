<?php

namespace App\Livewire;

use App\Models\Driver;
use App\Models\Receipt;
use App\Models\User;
use App\Services\RevenueSplit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Espace personnel du chauffeur : jours travaillés et prime du mois.
 * Le chauffeur ne voit que ses propres recettes, jamais la part du propriétaire.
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

        $data = [
            'driver' => $driver,
            'monthLabel' => ucfirst($this->start()->locale('fr')->isoFormat('MMMM YYYY')),
            'canGoNext' => $this->canGoNext(),
            'receipts' => collect(),
            'daysWorked' => 0,
            'paid' => RevenueSplit::money(0),
            'bonus' => RevenueSplit::money(0),
        ];

        if (! $driver instanceof Driver) {
            return view('livewire.driver-space', $data);
        }

        $receipts = Receipt::query()
            ->with('vehicle')
            ->where('driver_id', $driver->id)
            ->whereDate('received_on', '>=', $this->start()->toDateString())
            ->whereDate('received_on', '<=', $this->start()->endOfMonth()->toDateString())
            ->orderBy('received_on')
            ->get();

        $paidCents = $receipts->sum(fn (Receipt $receipt): int => RevenueSplit::cents($receipt->amount));
        $bonusCents = $receipts->sum(fn (Receipt $receipt): int => RevenueSplit::cents($receipt->driver_share));

        return view('livewire.driver-space', [
            ...$data,
            'receipts' => $receipts,
            'daysWorked' => $receipts->map(fn (Receipt $receipt): string => $receipt->received_on->toDateString())->unique()->count(),
            'paid' => RevenueSplit::money(RevenueSplit::fromCents($paidCents)),
            'bonus' => RevenueSplit::money(RevenueSplit::fromCents($bonusCents)),
        ]);
    }

    private function start(): CarbonInterface
    {
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month) === 1 ? $this->month : now()->format('Y-m');

        return CarbonImmutable::createFromFormat('!Y-m', $month);
    }

    private function canGoNext(): bool
    {
        return $this->start()->addMonth()->lessThanOrEqualTo(now()->startOfMonth());
    }
}
