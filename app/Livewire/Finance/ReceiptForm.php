<?php

namespace App\Livewire\Finance;

use App\Enums\PaymentMethod;
use App\Livewire\Concerns\EnsuresFinanceWrite;
use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\Vehicle;
use App\Services\RemittanceLedger;
use App\Services\RevenueSplit;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

class ReceiptForm extends Component
{
    use EnsuresFinanceWrite;

    public ?int $receiptId = null;

    public string $driver_id = '';

    public string $vehicle_id = '';

    public string $received_on = '';

    public string $amount = '';

    public string $label = '';

    /** @var array<int, array{method: string, amount: string}> */
    public array $payments = [];

    public function mount(?Receipt $receipt = null): void
    {
        $this->received_on = today()->toDateString();

        if (! $receipt instanceof Receipt) {
            $this->syncVehicle();

            return;
        }

        $receipt->load('payments');
        $this->receiptId = $receipt->id;
        $this->driver_id = (string) $receipt->driver_id;
        $this->vehicle_id = (string) $receipt->vehicle_id;
        $this->received_on = $receipt->received_on->toDateString();
        $this->amount = $receipt->amount;
        $this->label = $receipt->label ?? '';
        $this->payments = $receipt->payments
            ->map(fn (Payment $payment): array => [
                'method' => $payment->method->value,
                'amount' => $payment->amount,
            ])
            ->all();
    }

    public function updatedDriverId(): void
    {
        $this->syncVehicle();
    }

    public function updatedReceivedOn(): void
    {
        $this->syncVehicle();
    }

    public function addPayment(): void
    {
        $this->payments[] = ['method' => PaymentMethod::Cash->value, 'amount' => ''];
    }

    public function removePayment(int $index): void
    {
        unset($this->payments[$index]);
        $this->payments = array_values($this->payments);
    }

    public function save(): void
    {
        $this->payments = array_values(array_filter(
            $this->payments,
            fn (array $payment): bool => $payment['amount'] !== '' || $payment['method'] !== '',
        ));

        $this->syncVehicle();

        $validated = $this->validate([
            'driver_id' => ['required', 'exists:drivers,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'received_on' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'label' => ['nullable', 'string', 'max:255'],
            'payments' => ['array'],
            'payments.*.method' => ['required', Rule::enum(PaymentMethod::class)],
            'payments.*.amount' => ['required', 'numeric', 'min:0.01'],
        ], [
            'driver_id.required' => 'Le chauffeur est obligatoire.',
            'vehicle_id.required' => 'Aucun véhicule n’est affecté à ce chauffeur à cette date.',
            'received_on.required' => 'La date est obligatoire.',
            'amount.required' => 'Le montant de la recette est obligatoire.',
            'amount.min' => 'Le montant doit être supérieur à zéro.',
            'payments.*.amount.required' => 'Chaque paiement doit avoir un montant.',
            'payments.*.amount.min' => 'Chaque paiement doit être supérieur à zéro.',
        ]);

        $exists = Receipt::query()
            ->where('driver_id', $validated['driver_id'])
            ->where('vehicle_id', $validated['vehicle_id'])
            ->whereDate('received_on', $validated['received_on'])
            ->when($this->receiptId !== null, fn ($query) => $query->whereKeyNot($this->receiptId))
            ->exists();

        if ($exists) {
            $this->addError('received_on', 'Une recette existe déjà pour ce chauffeur, ce véhicule et cette date.');

            return;
        }

        $paymentCents = 0;

        foreach ($validated['payments'] as $payment) {
            $paymentCents += RevenueSplit::cents($payment['amount']);
        }

        if ($paymentCents > RevenueSplit::cents($validated['amount'])) {
            $this->addError('payments', 'Le total des paiements ne peut pas dépasser la recette.');

            return;
        }

        $receipt = DB::transaction(function () use ($validated): Receipt {
            $payload = [
                'driver_id' => $validated['driver_id'],
                'vehicle_id' => $validated['vehicle_id'],
                'received_on' => $validated['received_on'],
                'amount' => $validated['amount'],
                'label' => $validated['label'] !== '' ? $validated['label'] : null,
            ];

            if ($this->receiptId !== null) {
                $receipt = Receipt::query()->findOrFail($this->receiptId);
                $receipt->update($payload);
                $receipt->payments()->delete();
            } else {
                $receipt = Receipt::query()->create($payload);
            }

            foreach ($validated['payments'] as $payment) {
                $receipt->payments()->create([
                    'method' => $payment['method'],
                    'amount' => $payment['amount'],
                    'paid_on' => $validated['received_on'],
                ]);
            }

            return $receipt;
        });

        session()->flash('status', $this->receiptId !== null ? 'Recette mise à jour.' : 'Recette enregistrée.');

        $this->redirect(route('finance.receipts.show', $receipt));
    }

    public function render(): View
    {
        return view('livewire.finance.receipt-form', [
            'drivers' => Driver::query()->orderBy('last_name')->orderBy('first_name')->get(),
            'vehicleLabel' => $this->vehicleLabel(),
            'methods' => PaymentMethod::cases(),
            'split' => $this->amount !== '' && is_numeric($this->amount) ? RevenueSplit::of($this->amount) : null,
            'editing' => $this->receiptId !== null,
        ]);
    }

    private function syncVehicle(): void
    {
        if ($this->receiptId !== null) {
            return;
        }

        $assignment = $this->currentAssignment();
        $this->vehicle_id = $assignment instanceof Assignment ? (string) $assignment->vehicle_id : '';
    }

    private function vehicleLabel(): string
    {
        if ($this->vehicle_id !== '') {
            $vehicle = Vehicle::query()->find((int) $this->vehicle_id);

            if ($vehicle instanceof Vehicle) {
                return $vehicle->name().' · '.$vehicle->plate;
            }
        }

        $assignment = $this->currentAssignment();

        return $assignment?->vehicle
            ? $assignment->vehicle->name().' · '.$assignment->vehicle->plate
            : 'Aucun véhicule affecté à cette date';
    }

    private function currentAssignment(): ?Assignment
    {
        $driverId = $this->driver_id !== '' ? (int) $this->driver_id : 0;

        if ($driverId < 1 || $this->received_on === '') {
            return null;
        }

        return RemittanceLedger::assignmentForDriver($driverId, $this->received_on);
    }
}
