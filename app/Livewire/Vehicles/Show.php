<?php

namespace App\Livewire\Vehicles;

use App\Models\Vehicle;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Show extends Component
{
    public Vehicle $vehicle;

    public function mount(Vehicle $vehicle): void
    {
        $this->vehicle = $vehicle->load([
            'assignments' => fn ($query) => $query->with('driver')->orderByDesc('started_on'),
        ]);
    }

    public function render(): View
    {
        return view('livewire.vehicles.show');
    }
}
