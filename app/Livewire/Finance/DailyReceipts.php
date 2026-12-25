<?php

namespace App\Livewire\Finance;

use App\Enums\PaymentMethod;
use App\Livewire\Concerns\EnsuresFinanceWrite;
use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\Remittance;
use App\Models\Vehicle;
use App\Services\RemittanceLedger;
use App\Services\RevenueSplit;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Tableau de saisie du mois : une ligne par jour, comme le classeur de suivi.
 *
 * Seuls les montants viennent du navigateur. Le chauffeur, le véhicule et les
 * jours autorisés sont reconstruits depuis les affectations au moment d'enregistrer.
 */
class DailyReceipts extends Component
{
    use EnsuresFinanceWrite;

    public string $month = '';

    public string $driverId = '';

    /** @var array<string, string> Montant saisi par jour, clé AAAA-MM-JJ. */
    public array $amounts = [];

    public string $defaultAmount = '';

    public string $method = 'cash';

    public bool $collected = true;

    public ?string $notice = null;

    public function mount(): void
    {
        $this->month = now()->format('Y-m');
        $this->driverId = $this->drivers()[0]['id'] ?? '';
        $this->loadAmounts();
    }

    public function updatedMonth(): void
    {
        $this->notice = null;
        $this->resetErrorBag();
        $this->ensureDriver();
        $this->loadAmounts();
    }

    public function updatedDriverId(): void
    {
        $this->notice = null;
        $this->resetErrorBag();
        $this->ensureDriver();
        $this->loadAmounts();
    }

    public function previousMonth(): void
    {
        $this->shiftMonth(-1);
    }

    public function nextMonth(): void
    {
        $this->shiftMonth(1);
    }

    public function fillEmpty(): void
    {
        $this->resetErrorBag();

        if ($this->defaultAmount === '' || ! is_numeric($this->defaultAmount) || (float) $this->defaultAmount < 0.01) {
            $this->addError('defaultAmount', 'Saisissez un montant habituel valide.');

            return;
        }

        foreach ($this->days() as $day) {
            if ($day['editable'] && $day['receipt'] === null && trim($this->amounts[$day['date']] ?? '') === '') {
                $this->amounts[$day['date']] = $this->defaultAmount;
            }
        }

        $this->save();
    }

    public function saveDayAmount(string $date, string $amount): void
    {
        $this->amounts[$date] = $amount;
        $this->saveDay($date);
    }

    public function updated(string $name): void
    {
        if (preg_match('/^amounts\.(\d{4}-\d{2}-\d{2})$/', $name, $matches) === 1) {
            $this->resetErrorBag('amounts.'.$matches[1]);
        }
    }

    public function saveDay(string $date): void
    {
        $this->notice = null;
        $this->resetErrorBag('amounts.'.$date);

        if (! $this->monthIsValid()) {
            return;
        }

        $driver = $this->selectedDriver();

        if ($driver === null) {
            $this->addError('driverId', 'Choisissez un chauffeur.');

            return;
        }

        $day = null;

        foreach ($this->days() as $candidate) {
            if ($candidate['date'] === $date) {
                $day = $candidate;
                break;
            }
        }

        if ($day === null) {
            return;
        }

        $raw = trim($this->amounts[$date] ?? '');
        $receipt = $day['receipt'];

        if ($this->isCleared($raw)) {
            if ($receipt instanceof Receipt && $day['editable']) {
                $this->deleteDay($receipt);
                $this->notice = 'Journée retirée. Recettes et versements sont actualisés.';
                $this->loadAmounts();
            }

            return;
        }

        if (! $day['editable'] || $day['vehicle'] === null) {
            return;
        }

        if (! is_numeric($raw) || (float) $raw < 0.01 || (float) $raw > 99_999_999) {
            $this->addError('amounts.'.$date, 'Le montant doit être supérieur à zéro.');

            return;
        }

        if ($receipt instanceof Receipt && RevenueSplit::cents($raw) === RevenueSplit::cents($receipt->amount)) {
            return;
        }

        if ($receipt instanceof Receipt) {
            $problem = $this->updateProblem($receipt, $raw);

            if ($problem !== null) {
                $this->addError('amounts.'.$date, $problem);

                return;
            }
        }

        try {
            if ($receipt instanceof Receipt) {
                $this->updateReceipt($receipt, $raw);
                $this->notice = 'Recette mise à jour. Le cumul des recettes est actualisé.';
            } else {
                $this->createReceipt($driver, $day['vehicle']->id, $date, $raw);
                $this->notice = 'Recette enregistrée. Le cumul des recettes est actualisé.';
            }
        } catch (UniqueConstraintViolationException) {
            $this->addError('amounts.'.$date, 'Une recette vient d\'être enregistrée par un autre utilisateur. Rechargez la page.');

            return;
        }

        $this->loadAmounts();
    }

    public function save(): void
    {
        $this->notice = null;
        $this->resetErrorBag();

        $this->validate([
            'method' => ['required', Rule::enum(PaymentMethod::class)],
        ]);

        if (! $this->monthIsValid()) {
            $this->addError('month', 'Choisissez un mois valide.');

            return;
        }

        $driver = $this->selectedDriver();

        if ($driver === null) {
            $this->addError('driverId', 'Choisissez un chauffeur.');

            return;
        }

        $errors = [];
        $operations = [];

        foreach ($this->days() as $day) {
            $date = $day['date'];
            $raw = trim($this->amounts[$date] ?? '');
            $receipt = $day['receipt'];

            if ($this->isCleared($raw)) {
                if ($receipt instanceof Receipt && $day['editable']) {
                    $operations[] = ['type' => 'delete', 'date' => $date, 'receipt' => $receipt];
                }

                continue;
            }

            if (! $day['editable'] || $day['vehicle'] === null) {
                continue;
            }

            if (! is_numeric($raw) || (float) $raw < 0.01 || (float) $raw > 99_999_999) {
                $errors[$date] = 'Le montant doit être supérieur à zéro.';

                continue;
            }

            if (! $receipt instanceof Receipt) {
                $operations[] = ['type' => 'create', 'date' => $date, 'amount' => $raw, 'vehicle_id' => $day['vehicle']->id];

                continue;
            }

            if (RevenueSplit::cents($raw) === RevenueSplit::cents($receipt->amount)) {
                continue;
            }

            $problem = $this->updateProblem($receipt, $raw);

            if ($problem !== null) {
                $errors[$date] = $problem;

                continue;
            }

            $operations[] = ['type' => 'update', 'date' => $date, 'amount' => $raw, 'receipt' => $receipt];
        }

        if ($errors !== []) {
            foreach ($errors as $date => $message) {
                $this->addError('amounts.'.$date, $message);
            }
        }

        if ($operations === []) {
            if ($errors === []) {
                $this->notice = 'Aucun changement à enregistrer.';
            }

            return;
        }

        try {
            DB::transaction(function () use ($operations, $driver): void {
                foreach ($operations as $operation) {
                    match ($operation['type']) {
                        'create' => $this->createReceipt($driver, $operation['vehicle_id'], $operation['date'], $operation['amount']),
                        'delete' => $this->deleteDay($operation['receipt']),
                        default => $this->updateReceipt($operation['receipt'], $operation['amount']),
                    };
                }
            });
        } catch (UniqueConstraintViolationException) {
            $this->addError('month', 'Une recette vient d\'être enregistrée par un autre utilisateur. Rechargez la page.');

            return;
        }

        $created = count(array_filter($operations, fn (array $operation): bool => $operation['type'] === 'create'));
        $deleted = count(array_filter($operations, fn (array $operation): bool => $operation['type'] === 'delete'));
        $updated = count($operations) - $created - $deleted;

        $this->notice = collect([
            $created > 0 ? $created.' recette(s) enregistrée(s)' : null,
            $updated > 0 ? $updated.' recette(s) mise(s) à jour' : null,
            $deleted > 0 ? $deleted.' journée(s) retirée(s)' : null,
        ])->filter()->implode(' et ').'.';

        $this->loadAmounts();
    }

    public function render(): View
    {
        $valid = $this->monthIsValid();
        $days = $valid ? $this->days() : [];

        $totalCents = 0;
        $driverCents = 0;
        $ownerCents = 0;
        $ownerExpenseCents = 0;
        $driverExpenseCents = 0;
        $entered = 0;
        $display = [];

        foreach ($days as $day) {
            $raw = trim($this->amounts[$day['date']] ?? '');
            $split = is_numeric($raw) && (float) $raw >= 0.01 ? RevenueSplit::of($raw) : null;
            $balance = null;

            if ($split !== null) {
                $entered++;
                $totalCents += RevenueSplit::cents($raw);
                $driverCents += RevenueSplit::cents($split['driver']);
                $ownerCents += RevenueSplit::cents($split['owner']);
                $balance = RevenueSplit::fromCents(
                    RevenueSplit::cents($split['owner']) - RevenueSplit::cents($day['ownerExpenses'])
                );
            } elseif (RevenueSplit::cents($day['ownerExpenses']) > 0) {
                $balance = RevenueSplit::fromCents(-RevenueSplit::cents($day['ownerExpenses']));
            }

            $ownerExpenseCents += RevenueSplit::cents($day['ownerExpenses']);
            $driverExpenseCents += RevenueSplit::cents($day['driverExpenses']);

            $display[] = [...$day, 'split' => $split, 'balance' => $balance];
        }

        $balanceCents = $ownerCents - $ownerExpenseCents;
        $driver = $this->selectedDriver();

        return view('livewire.finance.daily-receipts', [
            'days' => $display,
            'drivers' => $this->drivers(),
            'vehicleLabel' => $this->vehicleLabel(),
            'monthValid' => $valid,
            'monthLabel' => $valid ? $this->monthLabel() : '',
            'canGoNext' => $valid && $this->start()->addMonth()->lessThanOrEqualTo(now()->startOfMonth()),
            'methods' => PaymentMethod::cases(),
            'entered' => $entered,
            'total' => RevenueSplit::fromCents($totalCents),
            'driverTotal' => RevenueSplit::fromCents($driverCents),
            'ownerTotal' => RevenueSplit::fromCents($ownerCents),
            'ownerExpenseTotal' => RevenueSplit::fromCents($ownerExpenseCents),
            'driverExpenseTotal' => RevenueSplit::fromCents($driverExpenseCents),
            'balanceTotal' => RevenueSplit::fromCents($balanceCents),
            'selectedDriver' => $driver,
        ]);
    }

    /**
     * @return list<array{id: string, driver: Driver, label: string}>
     */
    private function drivers(): array
    {
        if (! $this->monthIsValid()) {
            return [];
        }

        $start = $this->start();
        $end = $start->endOfMonth();
        $drivers = [];

        $assignments = Assignment::query()
            ->with('driver')
            ->whereDate('started_on', '<=', $end->toDateString())
            ->where(fn ($query) => $query->whereNull('ended_on')->orWhereDate('ended_on', '>=', $start->toDateString()))
            ->get();

        foreach ($assignments as $assignment) {
            if ($assignment->driver === null) {
                continue;
            }

            $drivers[$assignment->driver_id] = [
                'id' => (string) $assignment->driver_id,
                'driver' => $assignment->driver,
                'label' => $assignment->driver->fullName(),
            ];
        }

        $receipts = Receipt::query()
            ->with('driver')
            ->whereDate('received_on', '>=', $start->toDateString())
            ->whereDate('received_on', '<=', $end->toDateString())
            ->whereNotNull('driver_id')
            ->get();

        foreach ($receipts as $receipt) {
            if ($receipt->driver === null || isset($drivers[$receipt->driver_id])) {
                continue;
            }

            $drivers[$receipt->driver_id] = [
                'id' => (string) $receipt->driver_id,
                'driver' => $receipt->driver,
                'label' => $receipt->driver->fullName(),
            ];
        }

        $sorted = array_values($drivers);
        usort($sorted, fn (array $left, array $right): int => $left['label'] <=> $right['label']);

        return $sorted;
    }

    /**
     * @return list<array{
     *     date: string,
     *     label: string,
     *     weekday: string,
     *     sunday: bool,
     *     future: bool,
     *     assigned: bool,
     *     editable: bool,
     *     receipt: Receipt|null,
     *     vehicle: Vehicle|null,
     *     ownerExpenses: string,
     *     driverExpenses: string,
     *     motif: string
     * }>
     */
    private function days(): array
    {
        $driver = $this->selectedDriver();

        if ($driver === null || ! $this->monthIsValid()) {
            return [];
        }

        $start = $this->start();
        $end = $start->endOfMonth();
        $today = today()->toDateString();

        $assignments = Assignment::query()
            ->with('vehicle')
            ->where('driver_id', $driver->id)
            ->whereDate('started_on', '<=', $end->toDateString())
            ->where(fn ($query) => $query->whereNull('ended_on')->orWhereDate('ended_on', '>=', $start->toDateString()))
            ->get();

        $receipts = Receipt::query()
            ->with('vehicle')
            ->withSum('payments as collected_amount', 'amount')
            ->withSum('remittances as remitted_amount', 'amount')
            ->where('driver_id', $driver->id)
            ->whereDate('received_on', '>=', $start->toDateString())
            ->whereDate('received_on', '<=', $end->toDateString())
            ->get()
            ->keyBy(fn (Receipt $receipt): string => $receipt->received_on->toDateString());

        $days = [];

        for ($day = $start; $day->lessThanOrEqualTo($end); $day = $day->addDay()) {
            $date = $day->toDateString();
            $receipt = $receipts->get($date);
            $assignment = $this->assignmentOn($assignments, $date);
            $vehicle = $receipt instanceof Receipt ? $receipt->vehicle : $assignment?->vehicle;
            $assigned = $assignment instanceof Assignment;
            $dayExpenses = $vehicle instanceof Vehicle
                ? Expense::query()
                    ->where('vehicle_id', $vehicle->id)
                    ->whereDate('spent_on', $date)
                    ->get()
                : collect();
            $ownerExpenses = $this->sumExpenses($dayExpenses);
            $future = $date > $today;
            $localized = $day->locale('fr');
            $label = $localized instanceof CarbonImmutable ? $localized->isoFormat('DD/MM/YYYY') : $day->format('d/m/Y');
            $weekday = $localized instanceof CarbonImmutable ? ucfirst($localized->isoFormat('dddd')) : $day->format('l');

            $days[] = [
                'date' => $date,
                'label' => $label,
                'weekday' => $weekday,
                'sunday' => $day->isSunday(),
                'future' => $future,
                'assigned' => $assigned,
                'editable' => ! $future && ($assigned || $receipt instanceof Receipt),
                'receipt' => $receipt instanceof Receipt ? $receipt : null,
                'vehicle' => $vehicle instanceof Vehicle ? $vehicle : null,
                'ownerExpenses' => $ownerExpenses,
                'driverExpenses' => '0.00',
                'motif' => $dayExpenses
                    ->map(fn (Expense $expense): string => trim((string) $expense->label))
                    ->filter()
                    ->unique()
                    ->implode(', '),
            ];
        }

        return $days;
    }

    /**
     * @param  Collection<int, Assignment>  $assignments
     */
    private function assignmentOn(Collection $assignments, string $date): ?Assignment
    {
        return $assignments->first(function (Assignment $assignment) use ($date): bool {
            $started = $assignment->started_on->toDateString();
            $ended = $assignment->ended_on?->toDateString();

            return $started <= $date && ($ended === null || $ended >= $date);
        });
    }

    /**
     * @param  Collection<int, Expense>  $expenses
     */
    private function sumExpenses(Collection $expenses): string
    {
        $cents = $expenses->sum(fn (Expense $expense): int => RevenueSplit::cents($expense->amount));

        return RevenueSplit::fromCents((int) $cents);
    }

    private function selectedDriver(): ?Driver
    {
        foreach ($this->drivers() as $item) {
            if ($item['id'] === $this->driverId) {
                return $item['driver'];
            }
        }

        return null;
    }

    private function ensureDriver(): void
    {
        if ($this->selectedDriver() === null) {
            $this->driverId = $this->drivers()[0]['id'] ?? '';
        }
    }

    private function vehicleLabel(): string
    {
        $driver = $this->selectedDriver();

        if ($driver === null) {
            return 'Aucun véhicule affecté';
        }

        $assignment = RemittanceLedger::assignmentForDriver($driver->id, today()->toDateString())
            ?? RemittanceLedger::assignmentForDriver($driver->id, $this->start()->endOfMonth()->toDateString());

        if ($assignment?->vehicle instanceof Vehicle) {
            return $assignment->vehicle->name().' · '.$assignment->vehicle->plate;
        }

        foreach ($this->days() as $day) {
            if ($day['vehicle'] instanceof Vehicle) {
                return $day['vehicle']->name().' · '.$day['vehicle']->plate;
            }
        }

        return 'Aucun véhicule affecté';
    }

    private function monthLabel(): string
    {
        $localized = $this->start()->locale('fr');

        return $localized instanceof CarbonImmutable
            ? ucfirst($localized->isoFormat('MMMM YYYY'))
            : $this->start()->format('m/Y');
    }

    private function loadAmounts(): void
    {
        $this->amounts = [];

        foreach ($this->days() as $day) {
            $this->amounts[$day['date']] = $day['receipt'] instanceof Receipt ? $day['receipt']->amount : '';
        }
    }

    private function shiftMonth(int $months): void
    {
        $target = ($this->monthIsValid() ? $this->start() : now()->startOfMonth())->addMonths($months);

        if ($target->greaterThan(now()->startOfMonth())) {
            return;
        }

        $this->month = $target->format('Y-m');
        $this->updatedMonth();
    }

    private function monthIsValid(): bool
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month) !== 1) {
            return false;
        }

        return $this->month <= now()->format('Y-m');
    }

    private function start(): CarbonImmutable
    {
        $month = $this->monthIsValid() ? $this->month : now()->format('Y-m');

        $start = CarbonImmutable::createFromFormat('!Y-m', $month);

        return $start instanceof CarbonImmutable ? $start->startOfMonth() : now()->toImmutable()->startOfMonth();
    }

    private function updateProblem(Receipt $receipt, string $amount): ?string
    {
        $payments = $receipt->payments()->get();

        if ($this->isFullySettledByOnePayment($receipt, $payments)) {
            return null;
        }

        if (RevenueSplit::cents($payments->sum('amount')) > RevenueSplit::cents($amount)) {
            return 'Les paiements déjà encaissés dépassent ce montant. Modifiez la recette depuis Finances.';
        }

        return null;
    }

    /**
     * @param  Collection<int, Payment>  $payments
     */
    private function isFullySettledByOnePayment(Receipt $receipt, Collection $payments): bool
    {
        return $payments->count() === 1
            && RevenueSplit::cents($payments->first()?->amount) === RevenueSplit::cents($receipt->amount);
    }

    private function createReceipt(Driver $driver, int $vehicleId, string $date, string $amount): void
    {
        $receipt = Receipt::query()->create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicleId,
            'received_on' => $date,
            'amount' => $amount,
        ]);

        if ($this->collected) {
            $receipt->payments()->create([
                'method' => $this->method,
                'amount' => $amount,
                'paid_on' => $date,
            ]);
        }
    }

    private function updateReceipt(Receipt $receipt, string $amount): void
    {
        $stored = Receipt::query()->findOrFail($receipt->id);
        $payments = $stored->payments()->get();
        $settled = $this->isFullySettledByOnePayment($stored, $payments);

        $stored->update(['amount' => $amount]);

        if ($settled) {
            $payments->first()?->update(['amount' => $amount]);
        }
    }

    private function deleteDay(Receipt $receipt): void
    {
        $stored = Receipt::query()->findOrFail($receipt->id);

        Remittance::query()
            ->where(function (Builder $query) use ($stored): void {
                $query->where('receipt_id', $stored->id)
                    ->orWhere(function (Builder $sameDay) use ($stored): void {
                        $sameDay->where('driver_id', $stored->driver_id)
                            ->where('vehicle_id', $stored->vehicle_id)
                            ->whereDate('remitted_on', $stored->received_on->toDateString());
                    });
            })
            ->delete();

        $stored->delete();
    }

    private function isCleared(string $raw): bool
    {
        return $raw === '' || (is_numeric($raw) && (float) $raw == 0.0);
    }
}
