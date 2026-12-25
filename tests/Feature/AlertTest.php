<?php

use App\Enums\UserRole;
use App\Livewire\Alerts\Index;
use App\Mail\AlertDigestMail;
use App\Models\Driver;
use App\Models\OwnerAlert;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\AlertCenter;
use App\Services\OwnerSettings;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

test('une échéance crée une alerte sur la plateforme et envoie un e-mail', function () {
    Mail::fake();

    $owner = ownerUser();
    Vehicle::factory()->create([
        'owner_id' => $owner->id,
        'plate' => 'BZ-9090-AL',
        'insurance_expires_on' => now()->addDays(5)->toDateString(),
        'inspection_expires_on' => now()->addYear()->toDateString(),
    ]);

    AlertCenter::dispatchFor($owner);

    $this->actingAs($owner)
        ->get(route('alerts'))
        ->assertOk()
        ->assertSee('Alertes')
        ->assertSee('Assurance bientôt échue')
        ->assertSee('BZ-9090-AL');

    expect(OwnerAlert::query()->where('owner_id', $owner->id)->count())->toBeGreaterThan(0);

    Mail::assertSent(AlertDigestMail::class, function (AlertDigestMail $mail) use ($owner): bool {
        return $mail->hasTo($owner->email);
    });
});

test('un propriétaire ne voit pas les alertes d\'un autre espace', function () {
    $owner = ownerUser();
    $other = User::factory()->owner()->create();
    Vehicle::factory()->create([
        'owner_id' => $other->id,
        'plate' => 'BZ-1111-XX',
        'insurance_expires_on' => now()->subDay()->toDateString(),
    ]);

    AlertCenter::dispatchFor($other);

    $this->actingAs($owner)
        ->get(route('alerts'))
        ->assertOk()
        ->assertDontSee('BZ-1111-XX');
});

test('les alertes e-mail peuvent être désactivées', function () {
    Mail::fake();

    $owner = ownerUser();
    OwnerSettings::saveFor($owner->id, [
        'driver_share_percent' => 25,
        'insurance_alert_days' => 30,
        'inspection_alert_days' => 30,
        'license_alert_days' => 30,
        'alert_email_enabled' => false,
        'alert_platform_enabled' => true,
    ]);
    Driver::factory()->create([
        'owner_id' => $owner->id,
        'license_expires_on' => now()->subDay()->toDateString(),
    ]);

    AlertCenter::dispatchFor($owner);

    Mail::assertNothingSent();
    expect(OwnerAlert::query()->where('title', 'Permis échu')->exists())->toBeTrue();
});

test('le propriétaire peut marquer une alerte comme lue', function () {
    $owner = ownerUser();
    Vehicle::factory()->maintenance()->create([
        'owner_id' => $owner->id,
        'plate' => 'BZ-2040-KL',
    ]);

    AlertCenter::sync($owner->id);

    $alert = OwnerAlert::query()->where('owner_id', $owner->id)->first();

    expect($alert)->not->toBeNull();

    Livewire::actingAs($owner)
        ->test(Index::class)
        ->call('markRead', $alert->id)
        ->assertHasNoErrors();

    expect($alert->fresh()->read_at)->not->toBeNull();
});

test('un chauffeur n\'accède pas aux alertes de l\'espace', function () {
    $owner = User::factory()->owner()->create();
    $driver = Driver::factory()->create(['owner_id' => $owner->id]);
    $user = User::factory()->create([
        'role' => UserRole::Driver,
        'driver_id' => $driver->id,
        'owner_id' => $owner->id,
    ]);

    $this->actingAs($user)
        ->get(route('alerts'))
        ->assertRedirect(route('driver.space'));
});
