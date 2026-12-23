<?php

namespace Database\Factories;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'plate' => strtoupper(fake()->unique()->bothify('BZ-####-??')),
            'brand' => fake()->randomElement(['Toyota', 'Hyundai', 'Peugeot', 'Renault', 'Kia']),
            'model' => fake()->randomElement(['Corolla', 'Accent', '208', 'Clio', 'Picanto']),
            'year' => fake()->numberBetween(2014, (int) now()->year),
            'insurance_expires_on' => now()->addYear()->toDateString(),
            'inspection_expires_on' => now()->addMonths(8)->toDateString(),
            'status' => VehicleStatus::Available,
        ];
    }

    public function assigned(): static
    {
        return $this->state(fn (): array => [
            'status' => VehicleStatus::Assigned,
        ]);
    }

    public function broken(): static
    {
        return $this->state(fn (): array => [
            'status' => VehicleStatus::Broken,
        ]);
    }

    public function maintenance(): static
    {
        return $this->state(fn (): array => [
            'status' => VehicleStatus::Maintenance,
        ]);
    }
}
