<?php

use App\Livewire\Finance\ReceiptIndex;
use App\Models\Driver;
use App\Models\Receipt;
use App\Models\Vehicle;
use Livewire\Livewire;

test('la page des recettes s\'affiche', function () {
    $this->actingAs(ownerUser())
        ->get(route('finance.receipts'))
        ->assertOk()
        ->assertSee('SUIVI DES RECETTES')
        ->assertSee('Saisie du mois')
        ->assertDontSee('Nouvelle recette')
        ->assertSee('Jours saisis');
});

test('l\'ancienne page de nouvelle recette redirige vers la saisie du mois', function () {
    $this->actingAs(ownerUser())
        ->get('/finances/recettes/nouvelle')
        ->assertRedirect(route('finance.receipts.daily'));
});

test('les filtres de recettes réduisent la liste et les totaux', function () {
    ownerUser();
    $driver = Driver::factory()->create(['last_name' => 'Mambouka', 'first_name' => 'Jean-Pierre']);
    $other = Driver::factory()->create(['last_name' => 'Kibangou', 'first_name' => 'Mireille']);
    $vehicle = Vehicle::factory()->create(['plate' => 'BZ-1842-AA']);
    $second = Vehicle::factory()->create(['plate' => 'BZ-2201-BB']);

    Receipt::factory()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'amount' => 180000,
        'received_on' => today()->toDateString(),
        'label' => 'Recettes du jour',
    ]);
    Receipt::factory()->create([
        'driver_id' => $other->id,
        'vehicle_id' => $second->id,
        'amount' => 17000,
        'received_on' => today()->toDateString(),
        'label' => null,
    ]);

    Livewire::actingAs(ownerUser())
        ->test(ReceiptIndex::class)
        ->assertSee('Mambouka Jean-Pierre')
        ->assertSee('Kibangou Mireille')
        ->assertSee('180 000 FCFA')
        ->assertSee('17 000 FCFA')
        ->assertViewHas('total', '197000.00')
        ->assertViewHas('lineCount', 2)
        ->set('search', 'BZ-2201-BB')
        ->assertSee('17 000 FCFA')
        ->assertSee('Kibangou Mireille')
        ->assertDontSee('180 000 FCFA')
        ->assertViewHas('lineCount', 1)
        ->assertViewHas('total', '17000.00')
        ->assertViewHas('driverTotal', '4250.00')
        ->call('resetFilters')
        ->set('driverId', (string) $driver->id)
        ->assertSee('180 000 FCFA')
        ->assertDontSee('17 000 FCFA')
        ->assertViewHas('ownerTotal', '135000.00');
});

test('le total des recettes cumule toutes les saisies jusqu\'à aujourd\'hui', function () {
    ownerUser();
    $driver = Driver::factory()->create(['last_name' => 'Kibangou', 'first_name' => 'Mireille']);
    $vehicle = Vehicle::factory()->create(['plate' => 'BZ-1188-EE']);

    Receipt::factory()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'amount' => 17000,
        'received_on' => today()->subMonth()->toDateString(),
    ]);
    Receipt::factory()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'amount' => 17000,
        'received_on' => today()->toDateString(),
    ]);
    Receipt::factory()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'amount' => 17000,
        'received_on' => today()->addDay()->toDateString(),
    ]);

    Livewire::actingAs(ownerUser())
        ->test(ReceiptIndex::class)
        ->assertViewHas('total', '34000.00')
        ->assertViewHas('count', 2)
        ->assertViewHas('lineCount', 1)
        ->assertViewHas('dayCount', 2)
        ->assertSee('34 000 FCFA')
        ->assertSee('2 jours')
        ->assertSee('Kibangou Mireille')
        ->assertSee('Jusqu’au');
});

test('les recettes d\'un même chauffeur sont regroupées en une seule ligne', function () {
    ownerUser();
    $driver = Driver::factory()->create(['last_name' => 'Kibangou', 'first_name' => 'Mireille']);
    $other = Driver::factory()->create(['last_name' => 'Okombi', 'first_name' => 'Alain']);
    $vehicle = Vehicle::factory()->create(['plate' => 'BZ-1188-EE']);
    $second = Vehicle::factory()->create(['plate' => 'BZ-2201-BB']);

    foreach ([1, 2, 3] as $day) {
        Receipt::factory()->create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'amount' => 17000,
            'received_on' => today()->startOfMonth()->addDays($day - 1)->toDateString(),
        ]);
    }

    Receipt::factory()->create([
        'driver_id' => $other->id,
        'vehicle_id' => $second->id,
        'amount' => 20000,
        'received_on' => today()->toDateString(),
    ]);

    Livewire::actingAs(ownerUser())
        ->test(ReceiptIndex::class)
        ->assertViewHas('lineCount', 2)
        ->assertViewHas('dayCount', 4)
        ->assertViewHas('total', '71000.00')
        ->assertSee('Kibangou Mireille')
        ->assertSee('3 jours')
        ->assertSee('51 000 FCFA')
        ->assertSee('Okombi Alain')
        ->assertSee('1 jour')
        ->assertSee('20 000 FCFA')
        ->assertDontSee(today()->startOfMonth()->format('d/m/Y'));
});
