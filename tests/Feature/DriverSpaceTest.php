<?php

use App\Enums\UserRole;
use App\Livewire\Auth\ChangeAccessCode;
use App\Livewire\Auth\Login;
use App\Livewire\Drivers\Show;
use App\Livewire\DriverSpace;
use App\Models\Driver;
use App\Models\Receipt;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\DriverAccess;
use Livewire\Livewire;

function driverUser(?Driver $driver = null): User
{
    $owner = User::factory()->create(['role' => UserRole::Owner]);
    $owner->update(['owner_id' => $owner->id]);
    $driver ??= Driver::factory()->create(['owner_id' => $owner->id]);

    if ($driver->owner_id === null) {
        $driver->update(['owner_id' => $owner->id]);
    }

    Receipt::query()->where('driver_id', $driver->id)->update(['owner_id' => $driver->owner_id]);
    Vehicle::query()->whereIn('id', Receipt::query()->where('driver_id', $driver->id)->pluck('vehicle_id'))->update(['owner_id' => $driver->owner_id]);

    return User::factory()->create([
        'role' => UserRole::Driver,
        'driver_id' => $driver->id,
        'owner_id' => $driver->owner_id,
        'username' => 'chauffeur'.$driver->id,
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
        ->assertDontSee(route('finance.receipts.daily'), false)
        ->assertDontSee(route('finance.receipts'), false)
        ->assertDontSee(route('finance.remittances'), false)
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

test('un administrateur ne peut pas activer l\'accès du chauffeur d\'un autre propriétaire', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $owner = User::factory()->create(['role' => UserRole::Owner]);
    $owner->update(['owner_id' => $owner->id]);
    $driver = Driver::factory()->create(['owner_id' => $owner->id, 'email' => 'jean@acpe.cg']);

    $this->actingAs($admin)->get(route('drivers.show', $driver))->assertNotFound();

    expect(User::query()->where('email', 'jean@acpe.cg')->exists())->toBeFalse();
});

test('un administrateur active l\'accès d\'un chauffeur de son propre espace', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $driver = Driver::factory()->create([
        'owner_id' => $admin->id,
        'email' => 'admin.chauffeur@acpe.cg',
        'first_name' => 'Paul',
        'last_name' => 'AdminChauffeur',
    ]);

    $this->actingAs($admin)
        ->get(route('drivers.show', $driver))
        ->assertOk()
        ->assertSee('Activer l\'accès', false);

    Livewire::actingAs($admin)
        ->test(Show::class, ['driver' => $driver])
        ->call('activateAccess')
        ->assertHasNoErrors();

    $created = User::query()->where('email', 'admin.chauffeur@acpe.cg')->firstOrFail();

    expect($created->role)->toBe(UserRole::Driver)
        ->and($created->owner_id)->toBe($admin->id);
});

test('un chauffeur se connecte avec son e-mail et son code puis doit le changer', function () {
    $owner = User::factory()->create(['role' => UserRole::Owner]);
    $owner->update(['owner_id' => $owner->id]);
    $driver = Driver::factory()->create(['owner_id' => $owner->id, 'email' => 'jean@acpe.cg']);
    $code = DriverAccess::activate($driver);

    Livewire::test(Login::class)
        ->set('email', 'jean@acpe.cg')
        ->set('password', $code)
        ->call('authenticate')
        ->assertRedirect(route('access.change'));

    $this->assertAuthenticated();

    $this->get(route('driver.space'))->assertRedirect(route('access.change'));

    Livewire::actingAs(User::query()->where('email', 'jean@acpe.cg')->firstOrFail())
        ->test(ChangeAccessCode::class)
        ->set('current_code', $code)
        ->set('password', 'nouveau-code')
        ->set('password_confirmation', 'nouveau-code')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('driver.space'));

    expect(User::query()->where('email', 'jean@acpe.cg')->firstOrFail()->must_change_password)->toBeFalse();
});

test('le propriétaire peut réinitialiser, désactiver et réactiver l\'accès d\'un chauffeur', function () {
    $owner = User::factory()->create(['role' => UserRole::Owner]);
    $owner->update(['owner_id' => $owner->id]);
    $driver = Driver::factory()->create(['owner_id' => $owner->id, 'email' => 'jean@acpe.cg']);
    $firstCode = DriverAccess::activate($driver);

    $reset = Livewire::actingAs($owner)
        ->test(Show::class, ['driver' => $driver])
        ->call('resetAccess')
        ->assertHasNoErrors();

    $secondCode = $reset->get('issuedCode');
    $account = User::query()->where('driver_id', $driver->id)->firstOrFail();

    expect($secondCode)->not->toBe($firstCode)
        ->and($account->must_change_password)->toBeTrue();

    Livewire::test(Login::class)
        ->set('email', 'jean@acpe.cg')
        ->set('password', $firstCode)
        ->call('authenticate')
        ->assertHasErrors(['email']);

    Livewire::actingAs($owner)
        ->test(Show::class, ['driver' => $driver])
        ->call('revokeAccess');

    expect($account->fresh()->is_active)->toBeFalse();

    Livewire::actingAs($owner)
        ->test(Show::class, ['driver' => $driver])
        ->call('reactivateAccess');

    expect($account->fresh()->is_active)->toBeTrue();
});
