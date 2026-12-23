<?php

namespace App\Livewire\Vehicles;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use App\Services\AssignmentGuard;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->status = '';
        $this->resetPage();
    }

    public function render(): View
    {
        AssignmentGuard::releaseExpired();

        return view('livewire.vehicles.index', [
            'vehicles' => $this->vehicles(),
            'statuses' => VehicleStatus::cases(),
        ]);
    }

    /**
     * @return LengthAwarePaginator<int, Vehicle>
     */
    private function vehicles(): LengthAwarePaginator
    {
        return Vehicle::query()
            ->when($this->search !== '', function (Builder $query): void {
                $term = '%'.$this->search.'%';
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('plate', 'like', $term)
                        ->orWhere('brand', 'like', $term)
                        ->orWhere('model', 'like', $term);
                });
            })
            ->when($this->status !== '', fn (Builder $query) => $query->where('status', $this->status))
            ->orderBy('plate')
            ->paginate(8);
    }
}
