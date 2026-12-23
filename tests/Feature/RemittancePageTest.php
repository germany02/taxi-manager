<?php

use App\Livewire\Finance\RemittanceForm;
use App\Livewire\Finance\RemittanceIndex;
use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Receipt;
use App\Models\Remittance;
use App\Models\User;
use App\Models\Vehicle;
use Livewire\Livewire;

test('la page des versements s\'affiche', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('finance.remittances'))
        ->assertOk()
        ->assertSee('HISTORIQUE DES VERSEMENTS')
        ->assertSee('75 % de chaque recette')
        ->assertDontSee('Encaissé');
});

test('le total mensuel additionne les versements du chauffeur', function () {
    $driver = Driver::factory()->create(['last_name' => 'Koumba', 'first_name' => 'Grâce']);
    $vehicle = Vehicle::factory()->create(['plate' => 'BZ-3094-CC']);

    Assignment::query()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'started_on' => now()->startOfMonth()->toDateString(),
    ]);

    Receipt::factory()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'amount' => 17000,
        'received_on' => today()->toDateString(),
    ]);

    Remittance::factory()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'amount' => 12750,
        'remitted_on' => today()->toDateString(),
        'label' => 'Versement du jour',
    ]);
    Remittance::factory()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'amount' => 15000,
        'remitted_on' => today()->subDay()->toDateString(),
        'label' => 'Versement veille',
    ]);

    Livewire::actingAs(User::factory()->create())
        ->test(RemittanceIndex::class)
        ->set('driverId', (string) $driver->id)
        ->set('vehicleId', (string) $vehicle->id)
        ->assertSee('SUIVI JOURNALIER DES VERSEMENTS')
        ->assertSee('Versement du jour')
        ->assertSee('Versement veille')
        ->assertViewHas('paidTotal', '27750.00')
        ->assertViewHas('dueTotal', '12750.00');
});

test('un versement s\'enregistre sans être plafonné par la part propriétaire', function () {
    $driver = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create();

    Assignment::query()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'started_on' => now()->subMonth()->toDateString(),
    ]);

    Receipt::factory()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'amount' => 17000,
        'received_on' => today()->toDateString(),
    ]);

    Livewire::actingAs(User::factory()->create())
        ->test(RemittanceForm::class)
        ->set('driver_id', (string) $driver->id)
        ->set('amount', '17000')
        ->set('remitted_on', today()->toDateString())
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $remittance = Remittance::query()->firstOrFail();

    expect($remittance->amount)->toBe('17000.00')
        ->and($remittance->vehicle_id)->toBe($vehicle->id);
});
