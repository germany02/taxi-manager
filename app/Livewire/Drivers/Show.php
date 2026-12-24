<?php

namespace App\Livewire\Drivers;

use App\Enums\DriverStatus;
use App\Models\Driver;
use App\Models\DriverBonus;
use App\Models\User;
use App\Services\DriverAccess;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Show extends Component
{
    public Driver $driver;

    public string $bonus_amount = '';

    public string $bonus_label = '';

    public string $bonus_granted_on = '';

    public ?string $issuedCode = null;

    public function mount(Driver $driver): void
    {
        $this->driver = $driver->load([
            'assignments' => fn ($query) => $query->with('vehicle')->orderByDesc('started_on'),
            'trips' => fn ($query) => $query->with('vehicle')->orderByDesc('occurred_on'),
            'bonuses' => fn ($query) => $query->orderByDesc('granted_on'),
        ]);
        $this->bonus_granted_on = today()->toDateString();
    }

    public function grantBonus(): void
    {
        abort_unless(auth()->user()?->canWriteFinance(), 403);

        $validated = $this->validate([
            'bonus_amount' => ['required', 'numeric', 'gt:0'],
            'bonus_granted_on' => ['required', 'date'],
            'bonus_label' => ['nullable', 'string', 'max:255'],
        ], [
            'bonus_amount.required' => 'Le montant de la prime est obligatoire.',
            'bonus_amount.gt' => 'Le montant de la prime doit être supérieur à 0.',
            'bonus_granted_on.required' => 'La date de la prime est obligatoire.',
        ]);

        DriverBonus::query()->create([
            'driver_id' => $this->driver->id,
            'owner_id' => $this->driver->owner_id,
            'amount' => $validated['bonus_amount'],
            'granted_on' => $validated['bonus_granted_on'],
            'label' => $validated['bonus_label'] !== '' ? $validated['bonus_label'] : null,
        ]);

        $this->reset(['bonus_amount', 'bonus_label']);
        $this->bonus_granted_on = today()->toDateString();
        $this->driver->load(['bonuses' => fn ($query) => $query->orderByDesc('granted_on')]);
        session()->flash('status', 'Prime enregistrée.');
    }

    public function deactivate(): void
    {
        abort_unless(auth()->user()?->canWriteFleet(), 403);

        $this->driver->update(['status' => DriverStatus::Unavailable]);
        $this->driver->refresh();

        session()->flash('status', 'La fiche de '.$this->driver->fullName().' est désactivée.');
    }

    public function activateAccess(): void
    {
        $this->authorizeAccessManagement();
        $this->issuedCode = DriverAccess::activate($this->driver->fresh() ?? $this->driver);
        session()->flash('status', 'Accès activé. Communiquez le code au chauffeur.');
    }

    public function resetAccess(): void
    {
        $this->authorizeAccessManagement();
        $this->issuedCode = DriverAccess::reset($this->driver);
        session()->flash('status', 'Un nouveau code d\'accès a été généré.');
    }

    public function revokeAccess(): void
    {
        $this->authorizeAccessManagement();
        DriverAccess::revoke($this->driver);
        $this->issuedCode = null;
        session()->flash('status', 'L\'accès de '.$this->driver->fullName().' est désactivé.');
    }

    public function reactivateAccess(): void
    {
        $this->authorizeAccessManagement();
        DriverAccess::reactivate($this->driver);
        session()->flash('status', 'L\'accès de '.$this->driver->fullName().' est réactivé.');
    }

    public function render(): View
    {
        $account = DriverAccess::account($this->driver);

        return view('livewire.drivers.show', [
            'account' => $account,
            'accessStatus' => DriverAccess::status($this->driver),
            'canManageAccess' => auth()->user() instanceof User && auth()->user()->canManageUsers(),
        ]);
    }

    private function authorizeAccessManagement(): void
    {
        abort_unless(auth()->user()?->canManageUsers(), 403);
    }
}
