<?php

namespace App\Livewire\Drivers;

use App\Enums\DriverStatus;
use App\Models\Driver;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Show extends Component
{
    public Driver $driver;

    public function mount(Driver $driver): void
    {
        $this->driver = $driver->load([
            'assignments' => fn ($query) => $query->with('vehicle')->orderByDesc('started_on'),
            'trips' => fn ($query) => $query->with('vehicle')->orderByDesc('occurred_on'),
        ]);
    }

    public function deactivate(): void
    {
        $this->driver->update(['status' => DriverStatus::Unavailable]);
        $this->driver->refresh();

        session()->flash('status', 'La fiche de '.$this->driver->fullName().' est désactivée.');
    }

    public function render(): View
    {
        return view('livewire.drivers.show');
    }
}
