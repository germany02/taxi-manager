<?php

use App\Enums\UserRole;
use App\Livewire\DriverSpace;
use App\Livewire\Users\Form;
use App\Models\Driver;
use App\Models\Receipt;
use App\Models\User;
use App\Models\Vehicle;
use Livewire\Livewire;

function driverUser(?Driver $driver = null): User
{
    $driver ??= Driver::factory()->create();

    return User::factory()->create([
        'role' => UserRole::Driver,
        'driver_id' => $driver->id,
    ]);
}

test('un visiteur est renvoyé vers la connexion', function () {
    $this->get(route('driver.space'))->assertRedirect(route('login'));
});

test('un chauffeur n\'accède qu\'à son espace', function () {
    $user = driverUser();

    $this->actingAs($user)->get(route('driver.space'))->assertOk()->assertSee('Mon espace');

    foreach (['home', 'drivers', 'vehicles', 'finance', 'finance.receipts', 'trips', 'reports', 'settings', 'utilisateur'] as $route) {
        $this->actingAs($user)->get(route($route))->assertRedirect(route('driver.space'));
    }
});

test('le menu d\'un chauffeur ne contient que son espace', function () {
    $this->actingAs(driverUser())
        ->get(route('driver.space'))
        ->assertSee('Mon espace')
        ->assertDontSee('Finances')
        ->assertDontSee('Chauffeurs</a>', false);
});

test('le personnel est renvoyé vers le tableau de bord', function () {
    foreach ([UserRole::Admin, UserRole::Manager, UserRole::Accountant] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route('driver.space'))
            ->assertRedirect(route('home'));
    }
});

test('la connexion d\'un chauffeur mène à son espace', function () {
    $user = driverUser();

    $this->actingAs($user)->get(route('home'))->assertRedirect(route('driver.space'));
});

test('26 jours à 17 000 FCFA donnent une prime de 110 500 FCFA', function () {
    $driver = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create();
    $month = now()->subMonth()->startOfMonth();

    foreach (range(0, 25) as $day) {
        Receipt::factory()->create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'amount' => 17_000,
            'received_on' => $month->copy()->addDays($day)->toDateString(),
        ]);
    }

    Livewire::actingAs(driverUser($driver))
        ->test(DriverSpace::class)
        ->set('month', $month->format('Y-m'))
        ->assertSet('month', $month->format('Y-m'))
        ->assertViewHas('daysWorked', 26)
        ->assertViewHas('paid', '442 000 FCFA')
        ->assertViewHas('bonus', '110 500 FCFA')
        ->assertSee('4 250 FCFA');
});

test('un chauffeur ne voit que ses propres recettes du mois choisi', function () {
    $driver = Driver::factory()->create();
    $other = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create();
    $otherVehicle = Vehicle::factory()->create();

    Receipt::factory()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'amount' => 17_000,
        'received_on' => now()->toDateString(),
    ]);
    Receipt::factory()->create([
        'driver_id' => $other->id,
        'vehicle_id' => $otherVehicle->id,
        'amount' => 40_000,
        'received_on' => now()->toDateString(),
    ]);
    Receipt::factory()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'amount' => 30_000,
        'received_on' => now()->subMonth()->toDateString(),
    ]);

    Livewire::actingAs(driverUser($driver))
        ->test(DriverSpace::class)
        ->assertViewHas('daysWorked', 1)
        ->assertViewHas('bonus', '4 250 FCFA')
        ->assertDontSee('40 000 FCFA')
        ->assertDontSee('12 750 FCFA')
        ->call('previousMonth')
        ->assertViewHas('daysWorked', 1)
        ->assertViewHas('bonus', '7 500 FCFA');
});

test('deux véhicules le même jour comptent pour un seul jour travaillé', function () {
    $driver = Driver::factory()->create();

    foreach ([Vehicle::factory()->create(), Vehicle::factory()->create()] as $vehicle) {
        Receipt::factory()->create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'amount' => 8_000,
            'received_on' => now()->toDateString(),
        ]);
    }

    Livewire::actingAs(driverUser($driver))
        ->test(DriverSpace::class)
        ->assertViewHas('daysWorked', 1)
        ->assertViewHas('bonus', '4 000 FCFA');
});

test('on ne peut pas aller au-delà du mois en cours', function () {
    Livewire::actingAs(driverUser())
        ->test(DriverSpace::class)
        ->assertSet('month', now()->format('Y-m'))
        ->call('nextMonth')
        ->assertSet('month', now()->format('Y-m'))
        ->call('previousMonth')
        ->assertSet('month', now()->subMonthNoOverflow()->format('Y-m'))
        ->call('nextMonth')
        ->assertSet('month', now()->format('Y-m'));
});

test('un mois invalide retombe sur le mois en cours', function () {
    Livewire::actingAs(driverUser())
        ->test(DriverSpace::class)
        ->set('month', 'n\'importe quoi')
        ->assertOk()
        ->assertViewHas('daysWorked', 0);
});

test('un compte chauffeur sans fiche liée affiche un message', function () {
    $user = User::factory()->create(['role' => UserRole::Driver, 'driver_id' => null]);

    Livewire::actingAs($user)
        ->test(DriverSpace::class)
        ->assertSee('pas encore relié à une fiche chauffeur');
});

test('un administrateur crée un compte chauffeur relié à une fiche', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $driver = Driver::factory()->create();

    Livewire::actingAs($admin)
        ->test(Form::class)
        ->set('name', 'Jean Mambouka')
        ->set('email', 'jean@acpe.cg')
        ->set('role', UserRole::Driver->value)
        ->set('password', 'secret-pass')
        ->set('password_confirmation', 'secret-pass')
        ->call('save')
        ->assertHasErrors(['driver_id' => 'required'])
        ->set('driver_id', (string) $driver->id)
        ->call('save')
        ->assertHasNoErrors();

    $created = User::query()->where('email', 'jean@acpe.cg')->firstOrFail();

    expect($created->role)->toBe(UserRole::Driver)
        ->and($created->driver_id)->toBe($driver->id);
});

test('une fiche chauffeur ne peut être liée qu\'à un seul compte', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $driver = Driver::factory()->create();
    driverUser($driver);

    Livewire::actingAs($admin)
        ->test(Form::class)
        ->set('name', 'Doublon')
        ->set('email', 'doublon@acpe.cg')
        ->set('role', UserRole::Driver->value)
        ->set('driver_id', (string) $driver->id)
        ->set('password', 'secret-pass')
        ->set('password_confirmation', 'secret-pass')
        ->call('save')
        ->assertHasErrors(['driver_id' => 'unique']);
});

test('changer un compte chauffeur en gestionnaire retire le lien avec la fiche', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $user = driverUser();

    Livewire::actingAs($admin)
        ->test(Form::class, ['user' => $user])
        ->assertSet('driver_id', (string) $user->driver_id)
        ->set('role', UserRole::Manager->value)
        ->call('save')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->role)->toBe(UserRole::Manager)
        ->and($user->driver_id)->toBeNull();
});
