<?php

namespace App\Livewire\Drivers;

use App\Enums\DriverStatus;
use App\Models\Driver;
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

    public function filterStatus(string $status): void
    {
        $allowed = array_map(fn (DriverStatus $driverStatus): string => $driverStatus->value, DriverStatus::cases());
        $this->status = $this->status === $status || ! in_array($status, $allowed, true) ? '' : $status;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->status = '';
        $this->resetPage();
    }

    public function deactivate(int $driverId): void
    {
        abort_unless(auth()->user()?->canWriteFleet(), 403);

        $driver = Driver::query()->findOrFail($driverId);
        $driver->update(['status' => DriverStatus::Unavailable]);

        session()->flash('status', 'La fiche de '.$driver->fullName().' est désactivée.');
    }

    public function render(): View
    {
        $base = $this->baseQuery();

        return view('livewire.drivers.index', [
            'drivers' => $this->drivers(),
            'statuses' => DriverStatus::cases(),
            'totalCount' => (clone $base)->count(),
            'activeCount' => (clone $base)->where('status', DriverStatus::Active)->count(),
            'suspendedCount' => (clone $base)->where('status', DriverStatus::Suspended)->count(),
            'unavailableCount' => (clone $base)->where('status', DriverStatus::Unavailable)->count(),
            'assignedCount' => (clone $base)->whereHas('assignments', fn (Builder $query) => $query->whereNull('ended_on'))->count(),
            'expiredCount' => (clone $base)
                ->whereNotNull('license_expires_on')
                ->whereDate('license_expires_on', '<', today()->toDateString())
                ->count(),
            'filtersActive' => $this->search !== '' || $this->status !== '',
        ]);
    }

    /**
     * @return LengthAwarePaginator<int, Driver>
     */
    private function drivers(): LengthAwarePaginator
    {
        return $this->baseQuery()
            ->with([
                'account',
                'assignments' => function ($query): void {
                    $query->whereNull('ended_on')->with('vehicle');
                },
            ])
            ->when($this->status !== '', fn (Builder $query) => $query->where('status', $this->status))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(10);
    }

    /**
     * @return Builder<Driver>
     */
    private function baseQuery(): Builder
    {
        return Driver::query()
            ->when($this->search !== '', function (Builder $query): void {
                $term = '%'.$this->search.'%';
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('last_name', 'like', $term)
                        ->orWhere('first_name', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhere('license_number', 'like', $term)
                        ->orWhere('city', 'like', $term);
                });
            });
    }
}
