<?php

namespace App\Livewire\Finance;

use App\Enums\ExpenseCategory;
use App\Models\Expense;
use App\Models\Vehicle;
use App\Services\FinanceSummary;
use App\Services\RevenueSplit;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

class ExpenseIndex extends Component
{
    use WithFinancePeriod;
    use WithPagination;

    public string $vehicleId = '';

    public string $category = '';

    public string $search = '';

    public function mount(): void
    {
        $vehicle = request()->integer('vehicule');
        $this->vehicleId = $vehicle > 0 ? (string) $vehicle : '';
        $requested = (string) request()->query('categorie', '');
        $this->category = ExpenseCategory::tryFrom($requested) instanceof ExpenseCategory ? $requested : '';
    }

    public function updatedVehicleId(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function filterCategory(string $category): void
    {
        $this->category = $this->category === $category ? '' : $category;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->vehicleId = '';
        $this->category = '';
        $this->search = '';
        $this->resetPage();
    }

    public function render(): View
    {
        $range = $this->range();
        $start = $range['from']->toDateString();
        $end = $range['to']->toDateString();
        $rows = $this->filteredExpenses($start, $end)->get();

        $ownerCents = 0;
        $byCategory = [];

        foreach (ExpenseCategory::cases() as $item) {
            $byCategory[$item->value] = ['label' => $item->label(), 'cents' => 0, 'count' => 0];
        }

        foreach ($rows as $expense) {
            $ownerCents += RevenueSplit::cents($expense->amount);
        }

        foreach ($this->filteredExpenses($start, $end, false)->get() as $expense) {
            $byCategory[$expense->category->value]['cents'] += RevenueSplit::cents($expense->amount);
            $byCategory[$expense->category->value]['count']++;
        }

        return view('livewire.finance.expenses', [
            'expenses' => $this->filteredExpenses($start, $end)->paginate(10),
            'vehicles' => Vehicle::query()->orderBy('plate')->get(),
            'categories' => ExpenseCategory::cases(),
            'periodLabel' => $range['label'],
            'count' => $rows->count(),
            'total' => RevenueSplit::fromCents($ownerCents),
            'ownerTotal' => RevenueSplit::fromCents($ownerCents),
            'byCategory' => $byCategory,
            'filtersActive' => $this->vehicleId !== '' || $this->category !== '' || $this->search !== '',
        ]);
    }

    /**
     * @return Builder<Expense>
     */
    private function filteredExpenses(string $start, string $end, bool $withCategory = true): Builder
    {
        $vehicleId = $this->vehicleId !== '' ? (int) $this->vehicleId : null;
        $category = $withCategory ? ExpenseCategory::tryFrom($this->category) : null;
        $search = trim($this->search);

        return FinanceSummary::expenses($start, $end, null, $vehicleId, $category)
            ->when($search !== '', fn (Builder $query) => $query->where('label', 'like', '%'.$search.'%'));
    }
}
