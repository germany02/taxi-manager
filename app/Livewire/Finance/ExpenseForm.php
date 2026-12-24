<?php

namespace App\Livewire\Finance;

use App\Enums\ExpenseBearer;
use App\Enums\ExpenseCategory;
use App\Livewire\Concerns\EnsuresFinanceWrite;
use App\Models\Expense;
use App\Models\Vehicle;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class ExpenseForm extends Component
{
    use EnsuresFinanceWrite;

    public ?int $expenseId = null;

    public string $vehicle_id = '';

    public string $category = 'fuel';

    public string $amount = '';

    public string $spent_on = '';

    public string $label = '';

    public function mount(?Expense $expense = null): void
    {
        $this->spent_on = today()->toDateString();
        $vehicle = request()->integer('vehicule');

        if ($expense instanceof Expense) {
            $this->expenseId = $expense->id;
            $this->vehicle_id = (string) $expense->vehicle_id;
            $this->category = $expense->category->value;
            $this->amount = $expense->amount;
            $this->spent_on = $expense->spent_on->toDateString();
            $this->label = $expense->label ?? '';

            return;
        }

        if ($vehicle > 0) {
            $this->vehicle_id = (string) $vehicle;
        }
    }

    public function chooseCategory(string $category): void
    {
        if (ExpenseCategory::tryFrom($category) instanceof ExpenseCategory) {
            $this->category = $category;
        }
    }

    public function save(): void
    {
        $validated = $this->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'spent_on' => ['required', 'date'],
            'label' => ['nullable', 'string', 'max:255'],
        ], [
            'vehicle_id.required' => 'Le véhicule est obligatoire.',
            'category.required' => 'La catégorie est obligatoire.',
            'amount.required' => 'Le montant est obligatoire.',
            'amount.min' => 'Le montant doit être supérieur à zéro.',
            'spent_on.required' => 'La date est obligatoire.',
        ]);

        $payload = [
            'vehicle_id' => $validated['vehicle_id'],
            'category' => $validated['category'],
            'borne_by' => ExpenseBearer::Owner->value,
            'amount' => $validated['amount'],
            'spent_on' => $validated['spent_on'],
            'label' => $validated['label'] !== '' ? $validated['label'] : null,
        ];

        if ($this->expenseId !== null) {
            Expense::query()->findOrFail($this->expenseId)->update($payload);
            $message = 'Dépense mise à jour.';
        } else {
            Expense::query()->create($payload);
            $message = 'Dépense enregistrée.';
        }

        session()->flash('status', $message);

        $this->redirect(route('finance.expenses'));
    }

    public function render(): View
    {
        return view('livewire.finance.expense-form', [
            'vehicles' => Vehicle::query()->orderBy('plate')->get(),
            'categories' => ExpenseCategory::cases(),
            'editing' => $this->expenseId !== null,
        ]);
    }
}
