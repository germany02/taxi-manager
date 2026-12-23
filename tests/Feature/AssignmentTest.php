<?php

use App\Enums\DriverStatus;
use App\Enums\VehicleStatus;
use App\Livewire\Assignments\Form;
use App\Livewire\Assignments\Index;
use App\Models\Assignment;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use Livewire\Livewire;

test('un visiteur ne consulte pas les affectations', function () {
    $this->get(route('assignments'))->assertRedirect(route('login'));
});

test('une affectation est enregistrée et rend le véhicule affecté', function () {
    $user = User::factory()->create();
    $driver = Driver::factory()->create(['last_name' => 'Kibangou', 'first_name' => 'Mireille']);
    $vehicle = Vehicle::factory()->create(['plate' => 'BZ-1188-EE', 'brand' => 'Toyota', 'model' => 'Yaris']);

    Livewire::actingAs($user)
        ->test(Form::class)
        ->set('driver_id', (string) $driver->id)
        ->set('vehicle_id', (string) $vehicle->id)
        ->set('started_on', now()->subDay()->toDateString())
        ->set('ended_on', '')
        ->set('daily_amount', '17000')
        ->call('save')
        ->assertRedirect(route('assignments'));

    expect($vehicle->refresh()->status)->toBe(VehicleStatus::Assigned);

    $this->actingAs($user)
        ->get(route('assignments'))
        ->assertOk()
        ->assertSee('SUIVI DES AFFECTATIONS')
        ->assertSee('Kibangou Mireille')
        ->assertSee('BZ-1188-EE')
        ->assertSee('17 000 FCFA');
});

test('la page des affectations signale les versements journaliers à définir', function () {
    $user = User::factory()->create();
    $driver = Driver::factory()->create(['last_name' => 'Koumba', 'first_name' => 'Grâce']);
    $vehicle = Vehicle::factory()->create(['plate' => 'BZ-3094-CC']);

    Assignment::query()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'started_on' => now()->subMonth()->toDateString(),
        'ended_on' => null,
    ]);

    $this->actingAs($user)
        ->get(route('assignments'))
        ->assertOk()
        ->assertSee('Versement à définir')
        ->assertSee('À définir');

    Livewire::actingAs($user)
        ->test(Index::class)
        ->call('filterStatus', 'missing')
        ->assertSee('Koumba Grâce')
        ->assertSee('BZ-3094-CC');
});

test('un véhicule ne peut pas être affecté deux fois sur la même période', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->create();
    $first = Driver::factory()->create();
    $second = Driver::factory()->create();

    Assignment::query()->create([
        'driver_id' => $first->id,
        'vehicle_id' => $vehicle->id,
        'started_on' => now()->subMonth()->toDateString(),
        'ended_on' => null,
    ]);

    Livewire::actingAs($user)
        ->test(Form::class)
        ->set('driver_id', (string) $second->id)
        ->set('vehicle_id', (string) $vehicle->id)
        ->set('started_on', now()->toDateString())
        ->set('ended_on', '')
        ->set('daily_amount', '17000')
        ->call('save')
        ->assertHasErrors('started_on');

    expect(Assignment::query()->count())->toBe(1);
});

test('un chauffeur ne peut pas avoir deux véhicules sur la même période', function () {
    $user = User::factory()->create();
    $driver = Driver::factory()->create();
    $first = Vehicle::factory()->create();
    $second = Vehicle::factory()->create();

    Assignment::query()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $first->id,
        'started_on' => now()->subWeek()->toDateString(),
        'ended_on' => now()->addWeek()->toDateString(),
    ]);

    Livewire::actingAs($user)
        ->test(Form::class)
        ->set('driver_id', (string) $driver->id)
        ->set('vehicle_id', (string) $second->id)
        ->set('started_on', now()->toDateString())
        ->set('ended_on', now()->addDay()->toDateString())
        ->set('daily_amount', '15000')
        ->call('save')
        ->assertHasErrors('started_on');
});

test('une période déjà terminée peut précéder une nouvelle affectation', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->assigned()->create();
    $first = Driver::factory()->create();
    $second = Driver::factory()->create();

    Assignment::query()->create([
        'driver_id' => $first->id,
        'vehicle_id' => $vehicle->id,
        'started_on' => now()->subMonths(2)->toDateString(),
        'ended_on' => now()->subDay()->toDateString(),
    ]);

    Livewire::actingAs($user)
        ->test(Form::class)
        ->set('driver_id', (string) $second->id)
        ->set('vehicle_id', (string) $vehicle->id)
        ->set('started_on', now()->toDateString())
        ->set('ended_on', '')
        ->set('daily_amount', '17000')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('assignments'));
});

test('la date de fin ne peut pas précéder la date de début', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Form::class)
        ->set('driver_id', (string) Driver::factory()->create()->id)
        ->set('vehicle_id', (string) Vehicle::factory()->create()->id)
        ->set('started_on', now()->toDateString())
        ->set('ended_on', now()->subDay()->toDateString())
        ->set('daily_amount', '17000')
        ->call('save')
        ->assertHasErrors('ended_on');
});

test('un véhicule en panne ne reçoit pas d\'affectation en cours', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->broken()->create();

    Livewire::actingAs($user)
        ->test(Form::class)
        ->set('driver_id', (string) Driver::factory()->create()->id)
        ->set('vehicle_id', (string) $vehicle->id)
        ->set('started_on', now()->subMonth()->toDateString())
        ->set('ended_on', '')
        ->set('daily_amount', '17000')
        ->call('save')
        ->assertHasErrors('started_on');

    Livewire::actingAs($user)
        ->test(Form::class)
        ->set('driver_id', (string) Driver::factory()->create()->id)
        ->set('vehicle_id', (string) $vehicle->id)
        ->set('started_on', now()->subMonths(3)->toDateString())
        ->set('ended_on', now()->subMonth()->toDateString())
        ->set('daily_amount', '17000')
        ->call('save')
        ->assertRedirect(route('assignments'));

    expect($vehicle->refresh()->status)->toBe(VehicleStatus::Broken);
});

test('un chauffeur suspendu ne reçoit pas d\'affectation en cours', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Form::class)
        ->set('driver_id', (string) Driver::factory()->create(['status' => DriverStatus::Suspended])->id)
        ->set('vehicle_id', (string) Vehicle::factory()->create()->id)
        ->set('started_on', now()->toDateString())
        ->set('ended_on', '')
        ->set('daily_amount', '17000')
        ->call('save')
        ->assertHasErrors('started_on');
});

test('clôturer une affectation libère le véhicule le lendemain', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->assigned()->create();
    $assignment = Assignment::query()->create([
        'driver_id' => Driver::factory()->create()->id,
        'vehicle_id' => $vehicle->id,
        'started_on' => now()->subWeek()->toDateString(),
        'ended_on' => null,
    ]);

    Livewire::actingAs($user)
        ->test(Index::class)
        ->call('close', $assignment->id);

    expect($assignment->refresh()->ended_on?->toDateString())->toBe(now()->toDateString())
        ->and($vehicle->refresh()->status)->toBe(VehicleStatus::Assigned);

    $this->travel(1)->days();

    Livewire::actingAs($user)->test(Index::class);

    expect($vehicle->refresh()->status)->toBe(VehicleStatus::Available);
});
