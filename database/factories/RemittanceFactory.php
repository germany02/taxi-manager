<?php

namespace Database\Factories;

use App\Models\Remittance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Remittance>
 */
class RemittanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'amount' => fake()->numberBetween(5_000, 40_000),
            'remitted_on' => now()->toDateString(),
            'label' => 'Versement chauffeur',
        ];
    }
}
