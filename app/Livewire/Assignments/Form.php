<?php

namespace App\Livewire\Assignments;

use App\Livewire\Concerns\EnsuresFleetWrite;
use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Services\AssignmentGuard;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

class Form extends Component
{
    use EnsuresFleetWrite;

    public ?int $assignmentId = null;

    public string $driver_id = '';

    public string $vehicle_id = '';

    public string $started_on = '';

    public string $ended_on = '';

    public string $daily_amount = '';

    public function mount(?Assignment $assignment = null, ?int $driverId = null, ?int $vehicleId = null): void
    {
        if ($assignment instanceof Assignment) {
            $this->assignmentId = $assignment->id;
            $this->driver_id = (string) $assignment->driver_id;
            $this->vehicle_id = (string) $assignment->vehicle_id;
            $this->started_on = $assignment->started_on->toDateString();
            $this->ended_on = $assignment->ended_on?->toDateString() ?? '';
            $this->daily_amount = $assignment->daily_amount ?? '';

            return;
        }

        $this->started_on = today()->toDateString();
        $this->driver_id = $driverId ? (string) $driverId : '';
        $this->vehicle_id = $vehicleId ? (string) $vehicleId : '';
    }

    public function save(): void
    {
        if (blank($this->ended_on)) {
            $this->ended_on = '';
        }

        $validated = $this->validate($this->rules(), $this->messages());
        $endedOn = $validated['ended_on'] === '' ? null : $validated['ended_on'];
        $previousVehicleId = null;

        $message = AssignmentGuard::message(
            (int) $validated['driver_id'],
            (int) $validated['vehicle_id'],
            $validated['started_on'],
            $endedOn,
            $this->assignmentId,
        );

        if ($message !== null) {
            $this->addError('started_on', $message);

            return;
        }

        if ($this->assignmentId !== null) {
            $assignment = Assignment::query()->findOrFail($this->assignmentId);
            $previousVehicleId = $assignment->vehicle_id;
            $assignment->update([
                'driver_id' => $validated['driver_id'],
                'vehicle_id' => $validated['vehicle_id'],
                'started_on' => $validated['started_on'],
                'ended_on' => $endedOn,
                'daily_amount' => $validated['daily_amount'],
            ]);
            $notice = 'Affectation mise à jour.';
        } else {
            $assignment = Assignment::query()->create([
                'driver_id' => $validated['driver_id'],
                'vehicle_id' => $validated['vehicle_id'],
                'started_on' => $validated['started_on'],
                'ended_on' => $endedOn,
                'daily_amount' => $validated['daily_amount'],
            ]);
            $notice = 'Affectation enregistrée.';
        }

        AssignmentGuard::syncVehicle($assignment->vehicle);

        if ($previousVehicleId !== null && $previousVehicleId !== $assignment->vehicle_id) {
            $previous = Vehicle::query()->find($previousVehicleId);

            if ($previous instanceof Vehicle) {
                AssignmentGuard::syncVehicle($previous);
            }
        }

        session()->flash('status', $notice);

        $this->redirect(route('assignments'));
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'driver_id' => ['required', 'exists:drivers,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'started_on' => ['required', 'date'],
            'ended_on' => blank($this->ended_on) ? ['nullable'] : ['date', 'after_or_equal:started_on'],
            'daily_amount' => ['required', 'numeric', 'min:0.01'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'driver_id.required' => 'Le chauffeur est obligatoire.',
            'vehicle_id.required' => 'Le véhicule est obligatoire.',
            'started_on.required' => 'La date de début est obligatoire.',
            'ended_on.date' => 'La date de fin n\'est pas valide.',
            'ended_on.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
            'daily_amount.required' => 'Le versement journalier convenu est obligatoire.',
            'daily_amount.min' => 'Le versement journalier doit être supérieur à zéro.',
        ];
    }

    public function render(): View
    {
        return view('livewire.assignments.form', [
            'drivers' => $this->drivers(),
            'vehicles' => $this->vehicles(),
            'editing' => $this->assignmentId !== null,
        ]);
    }

    /**
     * @return Collection<int, Driver>
     */
    private function drivers(): Collection
    {
        return Driver::query()->orderBy('last_name')->orderBy('first_name')->get();
    }

    /**
     * @return Collection<int, Vehicle>
     */
    private function vehicles(): Collection
    {
        return Vehicle::query()->orderBy('plate')->get();
    }
}
