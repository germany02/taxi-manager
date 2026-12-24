<?php

namespace App\Livewire\Finance;

use App\Livewire\Concerns\EnsuresFinanceWrite;
use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Receipt;
use App\Models\Remittance;
use App\Models\Vehicle;
use App\Services\RemittanceLedger;
use App\Services\RevenueSplit;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class RemittanceForm extends Component
{
    use EnsuresFinanceWrite;

    public ?int $remittanceId = null;

    public string $driver_id = '';

    public string $vehicle_id = '';

    public string $amount = '';

    public string $remitted_on = '';

    public string $label = '';

    public function mount(?Remittance $remittance = null): void
    {
        $this->remitted_on = today()->toDateString();
        $driver = request()->integer('chauffeur');
        $vehicle = request()->integer('vehicule');
        $receiptId = request()->integer('recette');
        $day = (string) request()->query('jour', '');

        if ($remittance instanceof Remittance) {
            $this->remittanceId = $remittance->id;
            $this->driver_id = (string) $remittance->driver_id;
            $this->vehicle_id = (string) $remittance->vehicle_id;
            $this->amount = $remittance->amount;
            $this->remitted_on = $remittance->remitted_on->toDateString();
            $this->label = $remittance->label ?? '';

            return;
        }

        if ($receiptId > 0) {
            $receipt = Receipt::query()->find($receiptId);

            if ($receipt instanceof Receipt) {
                $this->driver_id = (string) $receipt->driver_id;
                $this->vehicle_id = (string) $receipt->vehicle_id;
                $this->remitted_on = $receipt->received_on->toDateString();
            }
        } else {
            $this->driver_id = $driver > 0 ? (string) $driver : '';
            $this->vehicle_id = $vehicle > 0 ? (string) $vehicle : '';

            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) === 1) {
                $this->remitted_on = $day;
            }
        }

        $this->syncVehicle();
        $this->fillSuggestedAmount();
    }

    public function updatedDriverId(): void
    {
        $this->syncVehicle();
        $this->fillSuggestedAmount();
    }

    public function updatedRemittedOn(): void
    {
        $this->syncVehicle();
        $this->fillSuggestedAmount();
    }

    public function save(): void
    {
        $this->syncVehicle();

        $validated = $this->validate([
            'driver_id' => ['required', 'exists:drivers,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'remitted_on' => ['required', 'date'],
            'label' => ['nullable', 'string', 'max:255'],
        ], [
            'driver_id.required' => 'Le chauffeur est obligatoire.',
            'vehicle_id.required' => 'Aucun véhicule n’est affecté à ce chauffeur à cette date.',
            'amount.required' => 'Le montant versé est obligatoire.',
            'amount.min' => 'Le montant doit être supérieur à zéro.',
            'remitted_on.required' => 'La date du versement est obligatoire.',
        ]);

        $receipt = Receipt::query()
            ->where('driver_id', $validated['driver_id'])
            ->where('vehicle_id', $validated['vehicle_id'])
            ->whereDate('received_on', $validated['remitted_on'])
            ->first();

        $payload = [
            'receipt_id' => $receipt?->id,
            'driver_id' => $validated['driver_id'],
            'vehicle_id' => $validated['vehicle_id'],
            'amount' => $validated['amount'],
            'remitted_on' => $validated['remitted_on'],
            'label' => $validated['label'] !== '' ? $validated['label'] : null,
        ];

        if ($this->remittanceId !== null) {
            Remittance::query()->findOrFail($this->remittanceId)->update($payload);
            $message = 'Versement mis à jour.';
        } else {
            Remittance::query()->create($payload);
            $message = 'Versement enregistré.';
        }

        session()->flash('status', $message);

        $this->redirect(route('finance.remittances', [
            'chauffeur' => $validated['driver_id'],
        ]));
    }

    public function render(): View
    {
        $driverId = $this->driver_id !== '' ? (int) $this->driver_id : null;
        $vehicleId = $this->vehicle_id !== '' ? (int) $this->vehicle_id : null;
        $due = null;
        $paid = null;
        $remaining = null;
        $receiptAmount = null;
        $assignment = $this->currentAssignment();

        if ($driverId !== null && $vehicleId !== null && $this->remitted_on !== '') {
            $receipt = RemittanceLedger::receiptOn($driverId, $vehicleId, $this->remitted_on);
            $receiptAmount = $receipt?->amount;
            $due = RemittanceLedger::dueOn($driverId, $vehicleId, $this->remitted_on);
            $paid = RemittanceLedger::paidOn($driverId, $vehicleId, $this->remitted_on);
            $remaining = RemittanceLedger::remainingOn($driverId, $vehicleId, $this->remitted_on);

            if ($this->remittanceId !== null) {
                $current = Remittance::query()->find($this->remittanceId);
                if ($current instanceof Remittance) {
                    $remaining = RevenueSplit::fromCents(
                        RevenueSplit::cents($remaining) + RevenueSplit::cents($current->amount)
                    );
                }
            }
        }

        return view('livewire.finance.remittance-form', [
            'drivers' => Driver::query()->orderBy('last_name')->orderBy('first_name')->get(),
            'vehicleLabel' => $this->vehicleLabel($assignment),
            'editing' => $this->remittanceId !== null,
            'receiptAmount' => $receiptAmount,
            'due' => $due,
            'paid' => $paid,
            'remaining' => $remaining,
        ]);
    }

    private function fillSuggestedAmount(): void
    {
        if ($this->remittanceId !== null || $this->amount !== '') {
            return;
        }

        $driverId = $this->driver_id !== '' ? (int) $this->driver_id : 0;
        $vehicleId = $this->vehicle_id !== '' ? (int) $this->vehicle_id : 0;

        if ($driverId < 1 || $vehicleId < 1 || $this->remitted_on === '') {
            return;
        }

        $remaining = RemittanceLedger::remainingOn($driverId, $vehicleId, $this->remitted_on);

        if (RevenueSplit::cents($remaining) > 0) {
            $this->amount = $remaining;
        }
    }

    private function syncVehicle(): void
    {
        if ($this->remittanceId !== null) {
            return;
        }

        $receipt = null;
        $driverId = $this->driver_id !== '' ? (int) $this->driver_id : 0;

        if ($driverId > 0 && $this->remitted_on !== '') {
            $receipt = Receipt::query()
                ->where('driver_id', $driverId)
                ->whereDate('received_on', $this->remitted_on)
                ->first();
        }

        if ($receipt instanceof Receipt) {
            $this->vehicle_id = (string) $receipt->vehicle_id;

            return;
        }

        $assignment = $this->currentAssignment();
        $this->vehicle_id = $assignment instanceof Assignment ? (string) $assignment->vehicle_id : $this->vehicle_id;
    }

    private function vehicleLabel(?Assignment $assignment): string
    {
        if ($this->vehicle_id !== '') {
            $vehicle = Vehicle::query()->find((int) $this->vehicle_id);

            if ($vehicle instanceof Vehicle) {
                return $vehicle->name().' · '.$vehicle->plate;
            }
        }

        return $assignment?->vehicle
            ? $assignment->vehicle->name().' · '.$assignment->vehicle->plate
            : 'Aucun véhicule affecté à cette date';
    }

    private function currentAssignment(): ?Assignment
    {
        $driverId = $this->driver_id !== '' ? (int) $this->driver_id : 0;

        if ($driverId < 1 || $this->remitted_on === '') {
            return null;
        }

        return RemittanceLedger::assignmentForDriver($driverId, $this->remitted_on);
    }
}
