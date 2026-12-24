<?php

use App\Enums\UserRole;
use App\Livewire\Drivers\Show;
use App\Livewire\Users\Form;
use App\Models\Driver;
use App\Models\Receipt;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

function makeOwner(string $name): User
{
    $owner = User::factory()->create([
        'name' => $name,
        'role' => UserRole::Owner,
    ]);
    $owner->update(['owner_id' => $owner->id]);

    return $owner->fresh();
}

test('un propriétaire ne voit que ses chauffeurs et ses recettes', function () {
    $owner = makeOwner('Propriétaire A');
    $other = makeOwner('Propriétaire B');
    $driver = Driver::factory()->create(['owner_id' => $owner->id, 'last_name' => 'Nsounda', 'first_name' => 'Alphonse']);
    $foreign = Driver::factory()->create(['owner_id' => $other->id, 'last_name' => 'Kibangou', 'first_name' => 'Paul']);
    $vehicle = Vehicle::factory()->create(['owner_id' => $owner->id]);
    $otherVehicle = Vehicle::factory()->create(['owner_id' => $other->id]);

    Receipt::factory()->create([
        'owner_id' => $owner->id,
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'amount' => 17000,
    ]);
    Receipt::factory()->create([
        'owner_id' => $other->id,
        'driver_id' => $foreign->id,
        'vehicle_id' => $otherVehicle->id,
        'amount' => 40000,
    ]);

    $this->actingAs($owner)
        ->get(route('drivers'))
        ->assertOk()
        ->assertSee('Nsounda')
        ->assertDontSee('Kibangou');

    $this->actingAs($owner)
        ->get(route('finance.receipts'))
        ->assertOk()
        ->assertSee('17 000 FCFA')
        ->assertDontSee('40 000 FCFA');

    $this->actingAs($owner)
        ->get(route('drivers.show', $foreign))
        ->assertNotFound();
});

test('l\'administrateur voit les données de tous les propriétaires', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $owner = makeOwner('Propriétaire A');
    $other = makeOwner('Propriétaire B');
    Driver::factory()->create(['owner_id' => $owner->id, 'last_name' => 'Nsounda']);
    Driver::factory()->create(['owner_id' => $other->id, 'last_name' => 'Kibangou']);

    $this->actingAs($admin)
        ->get(route('drivers'))
        ->assertOk()
        ->assertSee('Nsounda')
        ->assertSee('Kibangou');
});

test('un comptable consulte les finances sans pouvoir les modifier', function () {
    $owner = makeOwner('Propriétaire A');
    $accountant = User::factory()->create([
        'role' => UserRole::Accountant,
        'owner_id' => $owner->id,
    ]);

    $this->actingAs($accountant)->get(route('finance.receipts'))->assertOk();
    $this->actingAs($accountant)->get(route('finance.receipts.daily'))->assertForbidden();
    $this->actingAs($accountant)->get(route('drivers.create'))->assertForbidden();
    $this->actingAs($accountant)->get(route('utilisateur'))->assertForbidden();
});

test('enregistrer un chauffeur ne crée pas automatiquement son accès', function () {
    $owner = makeOwner('Propriétaire A');
    $driver = Driver::factory()->create(['owner_id' => $owner->id, 'email' => 'alphonse@acpe.cg']);

    expect(User::query()->where('driver_id', $driver->id)->exists())->toBeFalse();

    $this->actingAs($owner)
        ->get(route('drivers.show', $driver))
        ->assertOk()
        ->assertSee('Aucun accès')
        ->assertSee('Activer l\'accès', false);
});

test('un propriétaire active l\'accès d\'un chauffeur et reçoit un code unique', function () {
    $owner = makeOwner('Propriétaire A');
    $driver = Driver::factory()->create([
        'owner_id' => $owner->id,
        'email' => 'alphonse@acpe.cg',
        'first_name' => 'Alphonse',
        'last_name' => 'Nsounda',
    ]);

    Livewire::actingAs($owner)
        ->test(Show::class, ['driver' => $driver])
        ->call('activateAccess')
        ->assertHasNoErrors()
        ->assertSet('issuedCode', fn (?string $code): bool => is_string($code) && $code !== '');

    $created = User::query()->where('email', 'alphonse@acpe.cg')->firstOrFail();

    expect($created->role)->toBe(UserRole::Driver)
        ->and($created->owner_id)->toBe($owner->id)
        ->and($created->driver_id)->toBe($driver->id)
        ->and($created->must_change_password)->toBeTrue()
        ->and($created->is_active)->toBeTrue();
});

test('un propriétaire crée le compte de son comptable avec un code généré', function () {
    $owner = makeOwner('Propriétaire A');

    Livewire::actingAs($owner)
        ->test(Form::class)
        ->set('name', 'Aline Koumba')
        ->set('email', 'aline@acpe.cg')
        ->set('role', UserRole::Accountant->value)
        ->call('save')
        ->assertHasNoErrors();

    $created = User::query()->where('email', 'aline@acpe.cg')->firstOrFail();

    expect($created->role)->toBe(UserRole::Accountant)
        ->and($created->owner_id)->toBe($owner->id)
        ->and($created->must_change_password)->toBeTrue()
        ->and(Hash::check((string) session('access_code'), $created->password))->toBeTrue();
});

test('un propriétaire ne peut pas créer un administrateur', function () {
    $owner = makeOwner('Propriétaire A');

    Livewire::actingAs($owner)
        ->test(Form::class)
        ->set('name', 'Faux admin')
        ->set('email', 'faux@acpe.cg')
        ->set('role', UserRole::Admin->value)
        ->set('password', 'secret-pass')
        ->set('password_confirmation', 'secret-pass')
        ->call('save')
        ->assertHasErrors(['role']);
});
