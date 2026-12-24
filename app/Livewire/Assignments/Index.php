<?php

namespace App\Livewire\Assignments;

use App\Models\Assignment;
use App\Models\Driver;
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

    public string $filter = '';

    public string $driverId = '';

    public string $vehicleId = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDriverId(): void
    {
        $this->resetPage();
    }

    public function updatedVehicleId(): void
    {
        $this->resetPage();
    }

    public function filterStatus(string $filter): void
    {
        $this->filter = $filter;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->filter = '';
        $this->driverId = '';
        $this->vehicleId = '';
        $this->resetPage();
    }

    public function close(int $assignmentId): void
    {
        abort_unless(auth()->user()?->canWriteFleet(), 403);

        $assignment = Assignment::query()->with(['driver', 'vehicle'])->findOrFail($assignmentId);
        $end = today()->toDateString();

        if ($assignment->started_on->toDateString() > $end) {
            session()->flash('error', 'Cette affectation n\'a pas encore commencé.');

            return;
        }

        $message = AssignmentGuard::message(
            $assignment->driver_id,
            $assignment->vehicle_id,
            $assignment->started_on->toDateString(),
            $end,
            $assignment->id,
        );

        if ($message !== null) {
            session()->flash('error', $message);

            return;
        }

        $assignment->update(['ended_on' => $end]);
        AssignmentGuard::syncVehicle($assignment->vehicle);

        session()->flash('status', 'Affectation clôturée.');
    }

    public function render(): View
    {
        AssignmentGuard::releaseExpired();

        $base = $this->baseQuery();

        return view('livewire.assignments.index', [
            'assignments' => $this->assignments(),
            'drivers' => Driver::query()->orderBy('last_name')->orderBy('first_name')->get(),
            'vehicles' => Vehicle::query()->orderBy('plate')->get(),
            'currentCount' => (clone $base)->tap(fn (Builder $query) => $this->constrainCurrent($query))->count(),
            'closedCount' => (clone $base)->tap(fn (Builder $query) => $this->constrainClosed($query))->count(),
            'missingCount' => (clone $base)->tap(fn (Builder $query) => $this->constrainMissing($query))->count(),
            'filtersActive' => $this->search !== '' || $this->filter !== '' || $this->driverId !== '' || $this->vehicleId !== '',
        ]);
    }

    /**
     * @return LengthAwarePaginator<int, Assignment>
     */
    private function assignments(): LengthAwarePaginator
    {
        $query = $this->baseQuery()->with(['driver', 'vehicle']);

        if ($this->filter === 'current') {
            $this->constrainCurrent($query);
        }

        if ($this->filter === 'closed') {
            $this->constrainClosed($query);
        }

        if ($this->filter === 'missing') {
            $this->constrainMissing($query);
        }

        return $query
            ->orderByDesc('started_on')
            ->orderByDesc('id')
            ->paginate(12);
    }

    /**
     * @return Builder<Assignment>
     */
    private function baseQuery(): Builder
    {
        return Assignment::query()
            ->when($this->driverId !== '', fn (Builder $query) => $query->where('driver_id', (int) $this->driverId))
            ->when($this->vehicleId !== '', fn (Builder $query) => $query->where('vehicle_id', (int) $this->vehicleId))
            ->when($this->search !== '', function (Builder $query): void {
                $term = '%'.$this->search.'%';
                $query->where(function (Builder $query) use ($term): void {
                    $query->whereHas('driver', function (Builder $query) use ($term): void {
                        $query->where('last_name', 'like', $term)->orWhere('first_name', 'like', $term);
                    })->orWhereHas('vehicle', function (Builder $query) use ($term): void {
                        $query->where('plate', 'like', $term)
                            ->orWhere('brand', 'like', $term)
                            ->orWhere('model', 'like', $term);
                    });
                });
            });
    }

    /**
     * @param  Builder<Assignment>  $query
     */
    private function constrainCurrent(Builder $query): void
    {
        $today = today()->toDateString();

        $query->where('started_on', '<=', $today)
            ->where(function (Builder $query) use ($today): void {
                $query->whereNull('ended_on')->orWhere('ended_on', '>=', $today);
            });
    }

    /**
     * @param  Builder<Assignment>  $query
     */
    private function constrainClosed(Builder $query): void
    {
        $query->whereNotNull('ended_on')->where('ended_on', '<', today()->toDateString());
    }

    /**
     * @param  Builder<Assignment>  $query
     */
    private function constrainMissing(Builder $query): void
    {
        $this->constrainCurrent($query);
        $query->whereNull('daily_amount');
    }
}
