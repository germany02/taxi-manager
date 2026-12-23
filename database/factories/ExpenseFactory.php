<?php

namespace Database\Factories;

use App\Enums\ExpenseBearer;
use App\Enums\ExpenseCategory;
use App\Models\Expense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'amount' => fake()->numberBetween(5_000, 50_000),
            'category' => ExpenseCategory::Other,
            'borne_by' => ExpenseBearer::Owner,
            'spent_on' => now()->toDateString(),
            'label' => 'Dépense de fonctionnement',
        ];
    }
}
