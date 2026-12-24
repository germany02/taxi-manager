<?php

use App\Livewire\Dashboard;
use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Receipt;
use App\Models\Remittance;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\DashboardMetrics;
use Livewire\Livewire;

test('le tableau de bord résume la flotte et les flux du mois', function () {
    $user = User::factory()->create();

    $drivers = Driver::factory()->count(2)->create();
    Vehicle::factory()->count(2)->create();
    $assigned = Vehicle::factory()->assigned()->create();
    Assignment::query()->create([
        'driver_id' => $drivers->first()->id,
        'vehicle_id' => $assigned->id,
        'started_on' => now()->subDay()->toDateString(),
        'ended_on' => null,
    ]);
    Vehicle::factory()->maintenance()->create([
        'plate' => 'BZ-2040-KL',
        'brand' => 'Kia',
        'model' => 'Picanto',
    ]);

    Trip::factory()->create(['occurred_on' => now()->toDateString()]);
    Receipt::factory()->create(['amount' => 10_000, 'received_on' => now()->toDateString()]);
    Receipt::factory()->create(['amount' => 150_000, 'received_on' => now()->subMonth()->toDateString()]);
    Remittance::factory()->create(['amount' => 4_000, 'remitted_on' => now()->toDateString()]);
    Expense::factory()->create(['amount' => 2_500, 'spent_on' => now()->toDateString()]);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Tableau de bord')
        ->assertSee('ÉTAT DU PARC')
        ->assertSee('Disponibles')
        ->assertSee('En maintenance')
        ->assertSee('ALERTES')
        ->assertSee('BZ-2040-KL');

    Livewire::actingAs($user)
        ->test(Dashboard::class)
        ->assertViewHas('metrics', function (DashboardMetrics $metrics): bool {
            return $metrics->driverCount === 2
                && $metrics->vehicleCount === 4
                && $metrics->availableVehicles === 2
                && $metrics->assignedVehicles === 1
                && $metrics->maintenanceVehicles === 1
                && $metrics->tripCount === 1
                && $metrics->receipts === 10_000.0
                && $metrics->balance() === 7_500.0;
        })
        ->assertSee('10 000 FCFA')
        ->assertDontSee('160 000 FCFA')
        ->set('period', 'year')
        ->assertSee('160 000 FCFA')
        ->assertSee('Kia Picanto');
});

test('une période personnalisée invalide est signalée', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Dashboard::class)
        ->set('period', 'custom')
        ->set('from', now()->toDateString())
        ->set('to', now()->subDay()->toDateString())
        ->assertSet('rangeError', 'La date de fin doit être postérieure ou égale à la date de début.');
});

test('les autres modules indiquent qu\'ils arrivent ensuite', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('trips'))
        ->assertOk()
        ->assertSee('Courses')
        ->assertSee('Ce module sera mis en place à l\'étape suivante.', false);
});
