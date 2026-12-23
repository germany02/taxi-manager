<?php

namespace App\Livewire\Vehicles;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Form extends Component
{
    public ?int $vehicleId = null;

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

        if ($this->vehicleId !== null) {
            $vehicle = Vehicle::query()->findOrFail($this->vehicleId);
            $vehicle->update($validated);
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
            'plate' => ['required', 'string', 'max:20', Rule::unique('vehicles', 'plate')->ignore($this->vehicleId)],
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
        ]);
    }
}
