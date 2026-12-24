<?php

namespace App\Livewire\Drivers;

use App\Enums\DriverStatus;
use App\Livewire\Concerns\EnsuresFleetWrite;
use App\Models\Driver;
use App\Models\Receipt;
use App\Models\Remittance;
use App\Models\Trip;
use App\Models\User;
use App\Services\AccessScope;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Form extends Component
{
    use EnsuresFleetWrite;

    public ?int $driverId = null;

    public string $owner_id = '';

    public string $first_name = '';

    public string $last_name = '';

    public string $phone = '';

    public string $email = '';

    public string $address = '';

    public string $city = '';

    public string $license_number = '';

    public string $license_category = 'B';

    public string $license_issued_on = '';

    public string $license_expires_on = '';

    public string $status = 'active';

    public function mount(?Driver $driver = null): void
    {
        if (! $driver instanceof Driver) {
            return;
        }

        $this->driverId = $driver->id;
        $this->owner_id = $driver->owner_id !== null ? (string) $driver->owner_id : '';
        $this->first_name = $driver->first_name;
        $this->last_name = $driver->last_name;
        $this->phone = $driver->phone;
        $this->email = $driver->email ?? '';
        $this->address = $driver->address;
        $this->city = $driver->city;
        $this->license_number = $driver->license_number ?? '';
        $this->license_category = $driver->license_category;
        $this->license_issued_on = $driver->license_issued_on?->toDateString() ?? '';
        $this->license_expires_on = $driver->license_expires_on?->toDateString() ?? '';
        $this->status = $driver->status->value;
    }

    public function save(): void
    {
        $validated = $this->validate($this->rules(), $this->messages());
        $validated['owner_id'] = $this->resolvedOwnerId();

        if ($this->driverId !== null) {
            $driver = Driver::query()->findOrFail($this->driverId);
            $driver->update($validated);
            $this->syncOwnedRecords($driver);
            $message = 'Fiche chauffeur mise à jour.';
        } else {
            $driver = Driver::query()->create($validated);
            $message = 'Fiche chauffeur créée. L\'accès à la plateforme pourra être activé plus tard.';
        }

        session()->flash('status', $message);

        $this->redirect(route('drivers.show', $driver));
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', Rule::unique('drivers', 'email')->ignore($this->driverId)],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'owner_id' => [auth()->user() instanceof User && auth()->user()->isAdmin() ? 'nullable' : 'nullable', 'exists:users,id'],
            'license_number' => ['required', 'string', 'max:50', Rule::unique('drivers', 'license_number')->where(fn ($query) => $query->where('owner_id', $this->resolvedOwnerId()))->ignore($this->driverId)],
            'license_category' => ['required', 'string', 'max:10'],
            'license_issued_on' => ['required', 'date'],
            'license_expires_on' => ['required', 'date', 'after:license_issued_on'],
            'status' => ['required', Rule::enum(DriverStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'first_name.required' => 'Le prénom est obligatoire.',
            'last_name.required' => 'Le nom est obligatoire.',
            'phone.required' => 'Le téléphone est obligatoire.',
            'email.required' => 'L\'adresse e-mail est obligatoire.',
            'email.email' => 'L\'adresse e-mail n\'est pas valide.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée par un autre chauffeur.',
            'address.required' => 'L\'adresse est obligatoire.',
            'city.required' => 'La ville est obligatoire.',
            'license_number.required' => 'Le numéro de permis est obligatoire.',
            'license_number.unique' => 'Ce numéro de permis est déjà utilisé.',
            'license_category.required' => 'La catégorie du permis est obligatoire.',
            'license_issued_on.required' => 'La date de délivrance est obligatoire.',
            'license_expires_on.required' => 'La date d\'expiration est obligatoire.',
            'license_expires_on.after' => 'Le permis doit expirer après sa date de délivrance.',
            'status.required' => 'Le statut est obligatoire.',
        ];
    }

    public function render(): View
    {
        return view('livewire.drivers.form', [
            'statuses' => DriverStatus::cases(),
            'editing' => $this->driverId !== null,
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

    private function syncOwnedRecords(Driver $driver): void
    {
        $driver->assignments()->update(['owner_id' => $driver->owner_id]);
        $driver->bonuses()->update(['owner_id' => $driver->owner_id]);
        Receipt::query()->where('driver_id', $driver->id)->update(['owner_id' => $driver->owner_id]);
        Remittance::query()->where('driver_id', $driver->id)->update(['owner_id' => $driver->owner_id]);
        Trip::query()->where('driver_id', $driver->id)->update(['owner_id' => $driver->owner_id]);
        User::query()->where('driver_id', $driver->id)->update([
            'owner_id' => $driver->owner_id,
            'name' => $driver->fullName(),
            'email' => $driver->email,
        ]);
    }
}
