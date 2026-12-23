<?php

namespace Database\Factories;

use App\Enums\DriverStatus;
use App\Models\Driver;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Driver>
 */
class DriverFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'phone' => fake()->numerify('06 ### ## ##'),
            'email' => fake()->unique()->safeEmail(),
            'address' => fake()->streetAddress(),
            'city' => 'Brazzaville',
            'license_number' => strtoupper(fake()->unique()->bothify('CG-PERM-#####')),
            'license_category' => 'B',
            'license_issued_on' => now()->subYears(3)->toDateString(),
            'license_expires_on' => now()->addYears(2)->toDateString(),
            'status' => DriverStatus::Active,
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn (): array => [
            'status' => DriverStatus::Suspended,
        ]);
    }

    public function unavailable(): static
    {
        return $this->state(fn (): array => [
            'status' => DriverStatus::Unavailable,
        ]);
    }
}
