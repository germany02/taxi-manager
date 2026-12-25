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

test('l\'administrateur gère son propre espace sans voir l\'activité des autres propriétaires', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $owner = makeOwner('Propriétaire A');
    $foreignDriver = Driver::factory()->create(['owner_id' => $owner->id, 'last_name' => 'Nsounda']);
    Receipt::factory()->create(['owner_id' => $owner->id, 'amount' => 17000]);
    $ownDriver = Driver::factory()->create(['owner_id' => $admin->id, 'last_name' => 'AdminChauffeur', 'first_name' => 'Paul']);
    $ownVehicle = Vehicle::factory()->create(['owner_id' => $admin->id]);
    Receipt::factory()->create([
        'owner_id' => $admin->id,
        'driver_id' => $ownDriver->id,
        'vehicle_id' => $ownVehicle->id,
        'amount' => 12000,
    ]);

    $this->actingAs($admin)->get(route('drivers'))->assertOk()->assertSee('AdminChauffeur')->assertDontSee('Nsounda');
    $this->actingAs($admin)->get(route('vehicles'))->assertOk();
    $this->actingAs($admin)->get(route('finance'))->assertOk();
    $this->actingAs($admin)->get(route('finance.receipts'))->assertOk()->assertSee('12 000 FCFA')->assertDontSee('17 000 FCFA');
    $this->actingAs($admin)->get(route('assignments'))->assertOk();
    $this->actingAs($admin)->get(route('finance.remittances'))->assertOk();
    $this->actingAs($admin)->get(route('finance.expenses'))->assertOk();
    $this->actingAs($admin)->get(route('finance.report'))->assertOk();
    $this->actingAs($admin)->get(route('finance.receipts.daily'))->assertOk();
    $this->actingAs($admin)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Mon activité')
        ->assertSee(route('drivers'), false)
        ->assertDontSee('Nsounda')
        ->assertDontSee('17 000 FCFA');
    $this->actingAs($admin)
        ->get(route('drivers.show', $foreignDriver))
        ->assertNotFound();
});

test('un comptable consulte uniquement les rubriques autorisées', function () {
    $owner = makeOwner('Propriétaire A');
    $accountant = User::factory()->create([
        'role' => UserRole::Accountant,
        'owner_id' => $owner->id,
        'permissions' => [
            'can_view_receipts' => true,
            'can_view_remittances' => false,
            'can_view_expenses' => false,
            'can_view_reports' => false,
            'can_view_fleet' => false,
            'can_write_finance' => false,
            'can_manage_fleet' => false,
        ],
    ]);

    $this->actingAs($accountant)
        ->get(route('finance.receipts'))
        ->assertOk()
        ->assertSee(route('finance.receipts'), false)
        ->assertDontSee(route('finance.receipts.daily'), false)
        ->assertDontSee(route('finance.remittances'), false);
    $this->actingAs($accountant)->get(route('finance.remittances'))->assertForbidden();
    $this->actingAs($accountant)->get(route('finance.expenses'))->assertForbidden();
    $this->actingAs($accountant)->get(route('drivers'))->assertForbidden();
    $this->actingAs($accountant)->get(route('finance.receipts.daily'))->assertForbidden();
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

test('les pages d\'ajout de chauffeur et de véhicule s\'ouvrent', function () {
    $owner = makeOwner('Propriétaire A');
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($owner)
        ->get(route('drivers.create'))
        ->assertOk()
        ->assertSee('Nouvelle fiche chauffeur');

    $this->actingAs($owner)
        ->get(route('vehicles.create'))
        ->assertOk()
        ->assertSee('Nouvelle fiche véhicule');

    $this->actingAs($admin)
        ->get(route('drivers.create'))
        ->assertOk()
        ->assertSee('Nouvelle fiche chauffeur');

    $this->actingAs($admin)
        ->get(route('vehicles.create'))
        ->assertOk()
        ->assertSee('Nouvelle fiche véhicule');
});
