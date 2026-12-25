<?php

use App\Enums\UserRole;
use App\Livewire\Settings;
use App\Models\Driver;
use App\Models\Receipt;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\OwnerSettings;
use App\Services\RevenueSplit;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

test('la page paramètres présente les rubriques du compte et de l\'espace', function () {
    $owner = ownerUser();

    $this->actingAs($owner)
        ->get(route('settings'))
        ->assertOk()
        ->assertSee('Paramètres')
        ->assertSee('MON COMPTE')
        ->assertSee('MOT DE PASSE')
        ->assertSee('RÈGLES DE L\'ESPACE', false)
        ->assertSee('Répartition des recettes')
        ->assertSee('Alertes d\'échéance', false)
        ->assertSee('DÉPENSES ET DEVISE')
        ->assertSee('FCFA')
        ->assertSee('Carburant')
        ->assertDontSee('Ce module sera mis en place à l\'étape suivante.');
});

test('un administrateur voit aussi les raccourcis de la plateforme', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->get(route('settings'))
        ->assertOk()
        ->assertSee('Rôles')
        ->assertSee('Permissions')
        ->assertSee('Utilisateurs');
});

test('un propriétaire met à jour son compte et les règles de son espace', function () {
    $owner = ownerUser();

    Livewire::actingAs($owner)
        ->test(Settings::class)
        ->set('name', 'Propriétaire Congo')
        ->set('email', 'proprio.congo@acpe.cg')
        ->call('saveAccount')
        ->assertHasNoErrors();

    expect($owner->fresh()->name)->toBe('Propriétaire Congo')
        ->and($owner->fresh()->email)->toBe('proprio.congo@acpe.cg');

    Livewire::actingAs($owner)
        ->test(Settings::class)
        ->set('driver_share_percent', '30')
        ->set('insurance_alert_days', '15')
        ->set('inspection_alert_days', '20')
        ->set('license_alert_days', '10')
        ->call('saveSpace')
        ->assertHasNoErrors();

    $settings = OwnerSettings::for($owner->id);

    expect($settings->driver_share_percent)->toBe(30)
        ->and($settings->insurance_alert_days)->toBe(15)
        ->and(RevenueSplit::driverPercent($owner->id))->toBe(30)
        ->and(RevenueSplit::of(10_000, 30))->toBe([
            'driver' => '3000.00',
            'owner' => '7000.00',
        ]);
});

test('la nouvelle répartition s\'applique aux recettes de cet espace seulement', function () {
    $owner = ownerUser();
    $other = User::factory()->owner()->create();
    $driver = Driver::factory()->create(['owner_id' => $owner->id]);
    $vehicle = Vehicle::factory()->create(['owner_id' => $owner->id]);

    OwnerSettings::saveFor($owner->id, [
        'driver_share_percent' => 40,
        'insurance_alert_days' => 30,
        'inspection_alert_days' => 30,
        'license_alert_days' => 30,
    ]);

    $receipt = Receipt::factory()->create([
        'owner_id' => $owner->id,
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'amount' => 10_000,
    ]);

    expect($receipt->fresh()->driver_share)->toBe('4000.00')
        ->and($receipt->fresh()->owner_share)->toBe('6000.00')
        ->and(RevenueSplit::driverPercent($other->id))->toBe(25);
});

test('un propriétaire peut changer son mot de passe', function () {
    $owner = ownerUser();

    Livewire::actingAs($owner)
        ->test(Settings::class)
        ->set('current_password', 'password')
        ->set('password', 'NouveauPass1')
        ->set('password_confirmation', 'NouveauPass1')
        ->call('savePassword')
        ->assertHasNoErrors();

    expect(Hash::check('NouveauPass1', $owner->fresh()->password))->toBeTrue();
});

test('un comptable voit son compte sans modifier les règles du propriétaire', function () {
    $owner = User::factory()->owner()->create();
    $accountant = User::factory()->create([
        'role' => UserRole::Accountant,
        'owner_id' => $owner->id,
    ]);

    $this->actingAs($accountant)
        ->get(route('settings'))
        ->assertOk()
        ->assertSee('MON COMPTE')
        ->assertSee('CODE D\'ACCÈS', false)
        ->assertDontSee('RÈGLES DE L\'ESPACE');
});
