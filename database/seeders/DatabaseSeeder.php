<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@acpe.cg'],
            [
                'name' => 'Administrateur',
                'role' => UserRole::Admin,
                'is_active' => true,
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'role' => UserRole::Manager,
                'is_active' => true,
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        $this->call(OperationsSeeder::class);
    }
}
