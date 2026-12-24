<?php

namespace App\Livewire\Vehicles;

use App\Enums\VehicleStatus;
use App\Livewire\Concerns\EnsuresFleetWrite;
use App\Models\Expense;
use App\Models\Receipt;
use App\Models\Remittance;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\AccessScope;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Form extends Component
{
    use EnsuresFleetWrite;

    public ?int $vehicleId = null;

    public string $owner_id = '';

    public string $plate = '';

    public string $brand = '';

    public string $model = '';

    public string $year = '';

    public string $insurance_expires_on = '';

    public string $inspection_expires_on = '';

    public string $status = 'available';

    public function mount(?Vehicle $vehicle = null): void
    {
        if (! $vehicle instanceof Vehicle) {
            $this->year = (string) now()->year;

            return;
        }

        $this->vehicleId = $vehicle->id;
        $this->owner_id = $vehicle->owner_id !== null ? (string) $vehicle->owner_id : '';
        $this->plate = $vehicle->plate;
        $this->brand = $vehicle->brand;
        $this->model = $vehicle->model;
        $this->year = (string) $vehicle->year;
        $this->insurance_expires_on = $vehicle->insurance_expires_on?->toDateString() ?? '';
        $this->inspection_expires_on = $vehicle->inspection_expires_on?->toDateString() ?? '';
        $this->status = $vehicle->status->value;
    }

    public function save(): void
    {
        $validated = $this->validate($this->rules(), $this->messages());
        $validated['plate'] = strtoupper(trim($validated['plate']));
        $validated['owner_id'] = $this->resolvedOwnerId();

        if ($this->vehicleId !== null) {
            $vehicle = Vehicle::query()->findOrFail($this->vehicleId);
            $vehicle->update($validated);
            $this->syncOwnedRecords($vehicle);
            $message = 'Fiche véhicule mise à jour.';
        } else {
            $vehicle = Vehicle::query()->create($validated);
            $message = 'Fiche véhicule créée.';
        }

        session()->flash('status', $message);

        $this->redirect(route('vehicles.show', $vehicle));
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'owner_id' => ['nullable', 'exists:users,id'],
            'plate' => ['required', 'string', 'max:20', Rule::unique('vehicles', 'plate')->where(fn ($query) => $query->where('owner_id', $this->resolvedOwnerId()))->ignore($this->vehicleId)],
            'brand' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:50'],
            'year' => ['required', 'integer', 'min:1990', 'max:'.(now()->year + 1)],
            'insurance_expires_on' => ['required', 'date'],
            'inspection_expires_on' => ['required', 'date'],
            'status' => ['required', Rule::enum(VehicleStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'plate.required' => 'L\'immatriculation est obligatoire.',
            'plate.unique' => 'Cette immatriculation est déjà utilisée.',
            'brand.required' => 'La marque est obligatoire.',
            'model.required' => 'Le modèle est obligatoire.',
            'year.required' => 'L\'année est obligatoire.',
            'year.integer' => 'L\'année doit être un nombre.',
            'year.min' => 'L\'année doit être postérieure à 1989.',
            'year.max' => 'L\'année est trop éloignée.',
            'insurance_expires_on.required' => 'La date d\'assurance est obligatoire.',
            'inspection_expires_on.required' => 'La date de visite technique est obligatoire.',
            'status.required' => 'L\'état est obligatoire.',
        ];
    }

    public function render(): View
    {
        return view('livewire.vehicles.form', [
            'statuses' => VehicleStatus::cases(),
            'editing' => $this->vehicleId !== null,
            'owners' => auth()->user() instanceof User && auth()->user()->isAdmin() ? AccessScope::owners() : collect(),
            'canChooseOwner' => auth()->user() instanceof User && auth()->user()->isAdmin(),
        ]);
    }

    private function resolvedOwnerId(): ?int
    {
        $user = auth()->user();

        if ($user instanceof User && ! $user->isAdmin()) {
            return $user->owner_id;
        }

        return $this->owner_id !== '' ? (int) $this->owner_id : null;
    }

    private function syncOwnedRecords(Vehicle $vehicle): void
    {
        $vehicle->assignments()->update(['owner_id' => $vehicle->owner_id]);
        Receipt::query()->where('vehicle_id', $vehicle->id)->update(['owner_id' => $vehicle->owner_id]);
        Remittance::query()->where('vehicle_id', $vehicle->id)->update(['owner_id' => $vehicle->owner_id]);
        Expense::query()->where('vehicle_id', $vehicle->id)->update(['owner_id' => $vehicle->owner_id]);
        Trip::query()->where('vehicle_id', $vehicle->id)->update(['owner_id' => $vehicle->owner_id]);
    }
}
