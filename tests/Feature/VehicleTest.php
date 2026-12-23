<?php

use App\Enums\VehicleStatus;
use App\Livewire\Vehicles\Form;
use App\Livewire\Vehicles\Index;
use App\Livewire\Vehicles\Show;
use App\Models\Assignment;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use Livewire\Livewire;

test('un visiteur ne consulte pas les véhicules', function () {
    $this->get(route('vehicles'))->assertRedirect(route('login'));
});

test('la liste affiche les véhicules et filtre par état', function () {
    $user = User::factory()->create();
    Vehicle::factory()->create(['plate' => 'BZ-1842-AA', 'brand' => 'Toyota', 'model' => 'Corolla']);
    Vehicle::factory()->broken()->create(['plate' => 'BZ-7815-HH', 'brand' => 'Hyundai', 'model' => 'i10']);

    $this->actingAs($user)
        ->get(route('vehicles'))
        ->assertOk()
        ->assertSee('BZ-1842-AA')
        ->assertSee('Ajouter un véhicule');

    Livewire::actingAs($user)
        ->test(Index::class)
        ->set('status', VehicleStatus::Broken->value)
        ->assertSee('BZ-7815-HH')
        ->assertDontSee('BZ-1842-AA');
});

test('une fiche véhicule peut être créée', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Form::class)
        ->set('plate', 'bz-1000-zz')
        ->set('brand', 'Suzuki')
        ->set('model', 'Alto')
        ->set('year', '2020')
        ->set('insurance_expires_on', now()->addYear()->toDateString())
        ->set('inspection_expires_on', now()->addMonths(6)->toDateString())
        ->set('status', VehicleStatus::Available->value)
        ->call('save')
        ->assertRedirect();

    $vehicle = Vehicle::query()->where('plate', 'BZ-1000-ZZ')->firstOrFail();

    expect($vehicle->brand)->toBe('Suzuki')
        ->and($vehicle->year)->toBe(2020);
});

test('une fiche véhicule peut être modifiée', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->create(['year' => 2016]);

    Livewire::actingAs($user)
        ->test(Form::class, ['vehicle' => $vehicle])
        ->set('year', '2021')
        ->set('status', VehicleStatus::Maintenance->value)
        ->call('save')
        ->assertRedirect(route('vehicles.show', $vehicle));

    expect($vehicle->refresh()->year)->toBe(2021)
        ->and($vehicle->status)->toBe(VehicleStatus::Maintenance);
});

test('la fiche présente les documents et l\'affectation en cours', function () {
    $user = User::factory()->create();
    $driver = Driver::factory()->create(['last_name' => 'Mambouka', 'first_name' => 'Jean-Pierre']);
    $vehicle = Vehicle::factory()->assigned()->create([
        'plate' => 'BZ-1842-AA',
        'insurance_expires_on' => now()->subDay()->toDateString(),
    ]);

    Assignment::query()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'started_on' => now()->subMonth()->toDateString(),
        'ended_on' => null,
    ]);

    Livewire::actingAs($user)
        ->test(Show::class, ['vehicle' => $vehicle])
        ->assertSee('BZ-1842-AA')
        ->assertSee('Cette assurance est échue.')
        ->assertSee('Mambouka Jean-Pierre');
});
