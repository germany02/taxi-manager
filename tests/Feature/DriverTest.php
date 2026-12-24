<?php

use App\Enums\DriverStatus;
use App\Livewire\Drivers\Form;
use App\Livewire\Drivers\Index;
use App\Livewire\Drivers\Show;
use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Livewire\Livewire;

test('un visiteur ne consulte pas les chauffeurs', function () {
    $this->get(route('drivers'))->assertRedirect(route('login'));
});

test('la liste affiche les chauffeurs et filtre par statut', function () {
    $user = User::factory()->create();
    $active = Driver::factory()->create(['last_name' => 'Mambouka', 'first_name' => 'Jean-Pierre']);
    Driver::factory()->suspended()->create(['last_name' => 'Tsoumbou', 'first_name' => 'Evens']);

    $this->actingAs($user)
        ->get(route('drivers'))
        ->assertOk()
        ->assertSee('Mambouka Jean-Pierre')
        ->assertSee('Ajouter un chauffeur');

    Livewire::actingAs($user)
        ->test(Index::class)
        ->set('status', DriverStatus::Suspended->value)
        ->assertSee('Tsoumbou Evens')
        ->assertDontSee('Mambouka Jean-Pierre')
        ->call('deactivate', $active->id);

    expect($active->refresh()->status)->toBe(DriverStatus::Unavailable);
});

test('une fiche chauffeur peut être créée puis consultée', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Form::class)
        ->set('first_name', 'Serge')
        ->set('last_name', 'Bokoua')
        ->set('phone', '06 777 88 99')
        ->set('email', 'serge.bokoua@acpe.cg')
        ->set('address', '15 avenue de la Paix')
        ->set('city', 'Talangaï')
        ->set('license_number', 'CG-PERM-00999')
        ->set('license_category', 'B')
        ->set('license_issued_on', now()->subYear()->toDateString())
        ->set('license_expires_on', now()->addYear()->toDateString())
        ->set('status', DriverStatus::Active->value)
        ->call('save')
        ->assertRedirect();

    $driver = Driver::query()->where('license_number', 'CG-PERM-00999')->firstOrFail();

    $this->actingAs($user)
        ->get(route('drivers.show', $driver))
        ->assertOk()
        ->assertSee('Bokoua Serge')
        ->assertSee('CG-PERM-00999')
        ->assertSee('Aucune affectation enregistrée');
});

test('une fiche peut être modifiée', function () {
    $user = User::factory()->create();
    $driver = Driver::factory()->create(['phone' => '06 000 00 00']);

    Livewire::actingAs($user)
        ->test(Form::class, ['driver' => $driver])
        ->set('phone', '06 999 00 11')
        ->call('save')
        ->assertRedirect(route('drivers.show', $driver));

    expect($driver->refresh()->phone)->toBe('06 999 00 11');
});

test('la fiche présente les affectations et les courses', function () {
    $user = User::factory()->create();
    $driver = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create([
        'brand' => 'Toyota',
        'model' => 'Corolla',
        'plate' => 'BZ-1842-AA',
    ]);

    Assignment::query()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'started_on' => now()->subMonth()->toDateString(),
        'ended_on' => null,
    ]);

    Trip::factory()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'occurred_on' => now()->toDateString(),
    ]);

    Livewire::actingAs($user)
        ->test(Show::class, ['driver' => $driver])
        ->assertSee('Toyota Corolla')
        ->assertSee('En cours')
        ->assertSee('BZ-1842-AA')
        ->call('deactivate');

    expect($driver->refresh()->status)->toBe(DriverStatus::Unavailable);
});
