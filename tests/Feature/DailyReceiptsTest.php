<?php

use App\Enums\UserRole;
use App\Livewire\DriverSpace;
use App\Livewire\Finance\DailyReceipts;
use App\Livewire\Finance\ReceiptIndex;
use App\Livewire\Finance\RemittanceIndex;
use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\Remittance;
use App\Models\User;
use App\Models\Vehicle;
use Livewire\Livewire;

function assign(Driver $driver, Vehicle $vehicle, ?string $from = null, ?string $to = null): Assignment
{
    return Assignment::query()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'started_on' => $from ?? now()->subMonth()->toDateString(),
        'ended_on' => $to,
    ]);
}

function dayKey(?string $date = null): string
{
    return $date ?? today()->toDateString();
}

test('un visiteur est renvoyé vers la connexion', function () {
    $this->get(route('finance.receipts.daily'))->assertRedirect(route('login'));
});

test('un chauffeur n\'accède pas à la saisie du jour', function () {
    $owner = User::factory()->create(['role' => UserRole::Owner]);
    $owner->update(['owner_id' => $owner->id]);
    $driver = Driver::factory()->create(['owner_id' => $owner->id]);
    $user = User::factory()->create(['role' => UserRole::Driver, 'driver_id' => $driver->id, 'owner_id' => $owner->id]);

    $this->actingAs($user)->get(route('finance.receipts.daily'))->assertRedirect(route('driver.space'));
});

test('la page s\'affiche et le menu des finances propose la saisie du jour', function () {
    $this->actingAs(ownerUser())
        ->get(route('finance.receipts.daily'))
        ->assertOk()
        ->assertSee('Saisie du jour')
        ->assertSee('SUIVI QUOTIDIEN')
        ->assertSee(route('finance.receipts.daily'), false)
        ->assertSee(route('finance.receipts'), false)
        ->assertSee(route('finance.remittances'), false);
});

test('la liste montre les chauffeurs affectés au mois choisi', function () {
    ownerUser();
    $present = Driver::factory()->create(['last_name' => 'Mambouka', 'first_name' => 'Jean']);
    $former = Driver::factory()->create(['last_name' => 'Okombi']);
    $none = Driver::factory()->create(['last_name' => 'Zéro']);
    $vehicle = Vehicle::factory()->create(['plate' => 'BZ-1111-AA']);
    $other = Vehicle::factory()->create();

    assign($present, $vehicle);
    assign($former, $other, now()->subMonths(3)->toDateString(), now()->subMonths(2)->toDateString());

    Livewire::actingAs(ownerUser())
        ->test(DailyReceipts::class)
        ->assertSee('Mambouka')
        ->assertSee('BZ-1111-AA')
        ->assertDontSee('Okombi')
        ->assertDontSee('Zéro')
        ->set('month', now()->subMonths(2)->format('Y-m'))
        ->assertSee('Okombi')
        ->assertDontSee('Mambouka');

    expect($none->exists)->toBeTrue();
});

test('la saisie enregistre les recettes remplies et ignore les cases vides', function () {
    ownerUser();
    $first = Driver::factory()->create();
    $second = Driver::factory()->create();
    $vehicleA = Vehicle::factory()->create();
    $vehicleB = Vehicle::factory()->create();
    assign($first, $vehicleA);
    assign($second, $vehicleB);

    Livewire::actingAs(ownerUser())
        ->test(DailyReceipts::class)
        ->set('driverId', (string) $first->id)
        ->set('amounts.'.dayKey(), '17000')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('recette(s) enregistrée(s)');

    expect(Receipt::query()->count())->toBe(1);

    $receipt = Receipt::query()->firstOrFail();

    expect($receipt->driver_id)->toBe($first->id)
        ->and($receipt->vehicle_id)->toBe($vehicleA->id)
        ->and($receipt->amount)->toBe('17000.00')
        ->and($receipt->driver_share)->toBe('4250.00')
        ->and($receipt->owner_share)->toBe('12750.00')
        ->and($receipt->received_on->toDateString())->toBe(today()->toDateString());

    $payment = Payment::query()->firstOrFail();

    expect($payment->receipt_id)->toBe($receipt->id)
        ->and($payment->amount)->toBe('17000.00')
        ->and($payment->method->value)->toBe('cash');
});

test('on peut choisir un autre mode de paiement ou ne pas marquer comme encaissé', function () {
    ownerUser();
    $driver = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create();
    assign($driver, $vehicle);

    Livewire::actingAs(ownerUser())
        ->test(DailyReceipts::class)
        ->set('driverId', (string) $driver->id)
        ->set('method', 'mobile')
        ->set('amounts.'.dayKey(), '10000')
        ->call('save')
        ->assertHasNoErrors()
        ->set('collected', false)
        ->set('amounts.'.dayKey(today()->subDay()->toDateString()), '12000')
        ->call('save')
        ->assertHasNoErrors();

    expect(Receipt::query()->count())->toBe(2)
        ->and(Payment::query()->count())->toBe(1)
        ->and(Payment::query()->firstOrFail()->method->value)->toBe('mobile');
});

test('le bouton remplit seulement les cases vides sans recette', function () {
    ownerUser();
    $driver = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create();
    assign($driver, $vehicle);
    Receipt::factory()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'amount' => 9000,
        'received_on' => today()->toDateString(),
    ]);

    $emptyDay = today()->day === 1
        ? today()->toDateString()
        : today()->startOfMonth()->toDateString();

    Livewire::actingAs(ownerUser())
        ->test(DailyReceipts::class)
        ->set('driverId', (string) $driver->id)
        ->set('defaultAmount', '17000')
        ->call('fillEmpty')
        ->assertSet('amounts.'.dayKey(), '9000.00')
        ->assertSet('amounts.'.$emptyDay, $emptyDay === dayKey() ? '9000.00' : '17000.00')
        ->set('defaultAmount', '')
        ->call('fillEmpty')
        ->assertHasErrors('defaultAmount');
});

test('une recette déjà saisie apparaît et peut être corrigée avec son encaissement', function () {
    ownerUser();
    $driver = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create();
    assign($driver, $vehicle);

    $receipt = Receipt::factory()->create(['driver_id' => $driver->id, 'vehicle_id' => $vehicle->id, 'amount' => 17000]);
    $receipt->payments()->create(['method' => 'cash', 'amount' => 17000, 'paid_on' => today()->toDateString()]);

    Livewire::actingAs(ownerUser())
        ->test(DailyReceipts::class)
        ->assertSet('amounts.'.dayKey(), '17000.00')
        ->assertSee('Enregistrée')
        ->set('amounts.'.dayKey(), '16000')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('recette(s) mise(s) à jour');

    $receipt->refresh();

    expect($receipt->amount)->toBe('16000.00')
        ->and($receipt->driver_share)->toBe('4000.00')
        ->and($receipt->payments()->sum('amount'))->toEqual(16000)
        ->and(Receipt::query()->count())->toBe(1);
});

test('une correction de recette reste possible même si un versement a déjà été enregistré', function () {
    ownerUser();
    $driver = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create();
    assign($driver, $vehicle);

    $receipt = Receipt::factory()->create(['driver_id' => $driver->id, 'vehicle_id' => $vehicle->id, 'amount' => 20000]);
    Remittance::factory()->create(['receipt_id' => $receipt->id, 'driver_id' => $driver->id, 'vehicle_id' => $vehicle->id, 'amount' => 14000]);

    Livewire::actingAs(ownerUser())
        ->test(DailyReceipts::class)
        ->set('amounts.'.dayKey(), '10000')
        ->call('save')
        ->assertHasNoErrors();

    expect($receipt->refresh()->amount)->toBe('10000.00');
});

test('une correction est refusée si les paiements encaissés dépassent le nouveau montant', function () {
    ownerUser();
    $driver = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create();
    assign($driver, $vehicle);

    $receipt = Receipt::factory()->create(['driver_id' => $driver->id, 'vehicle_id' => $vehicle->id, 'amount' => 20000]);
    $receipt->payments()->create(['method' => 'cash', 'amount' => 8000, 'paid_on' => today()->toDateString()]);
    $receipt->payments()->create(['method' => 'mobile', 'amount' => 6000, 'paid_on' => today()->toDateString()]);

    Livewire::actingAs(ownerUser())
        ->test(DailyReceipts::class)
        ->set('amounts.'.dayKey(), '10000')
        ->call('save')
        ->assertHasErrors(['amounts.'.dayKey()]);

    expect($receipt->refresh()->amount)->toBe('20000.00');
});

test('vider la case d\'une recette existante retire la journée', function () {
    ownerUser();
    $driver = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create();
    assign($driver, $vehicle);
    $receipt = Receipt::factory()->create(['driver_id' => $driver->id, 'vehicle_id' => $vehicle->id, 'amount' => 17000]);
    $receipt->payments()->create(['method' => 'cash', 'amount' => 17000, 'paid_on' => today()->toDateString()]);
    Remittance::factory()->create([
        'receipt_id' => $receipt->id,
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'amount' => 12750,
        'remitted_on' => today()->toDateString(),
    ]);

    Livewire::actingAs(ownerUser())
        ->test(DailyReceipts::class)
        ->set('amounts.'.dayKey(), '')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('journée(s) retirée(s)');

    expect(Receipt::query()->count())->toBe(0)
        ->and(Payment::query()->count())->toBe(0)
        ->and(Remittance::query()->count())->toBe(0);
});

test('une journée retirée disparaît des recettes et des versements', function () {
    ownerUser();
    $driver = Driver::factory()->create(['last_name' => 'Nsounda', 'first_name' => 'Alphonse']);
    $vehicle = Vehicle::factory()->create(['plate' => '021-RV-4']);
    assign($driver, $vehicle);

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
        'received_on' => today()->subDay()->toDateString(),
    ]);

    Livewire::actingAs(ownerUser())
        ->test(DailyReceipts::class)
        ->set('amounts.'.dayKey(), '')
        ->call('save')
        ->assertHasNoErrors();

    Livewire::actingAs(ownerUser())
        ->test(ReceiptIndex::class)
        ->assertViewHas('total', '17000.00')
        ->assertViewHas('dayCount', 1)
        ->assertSee('1 jour')
        ->assertSee('17 000 FCFA');

    Livewire::actingAs(ownerUser())
        ->test(RemittanceIndex::class)
        ->assertViewHas('dueTotal', '12750.00')
        ->assertDontSee(today()->format('d/m/Y'))
        ->assertSee(today()->subDay()->format('d/m/Y'));
});

test('une erreur sur une ligne n\'empêche pas l\'enregistrement des autres jours', function () {
    ownerUser();
    $driver = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create();
    assign($driver, $vehicle);

    Livewire::actingAs(ownerUser())
        ->test(DailyReceipts::class)
        ->set('amounts.'.dayKey(), '17000')
        ->set('amounts.'.dayKey(today()->subDay()->toDateString()), 'abc')
        ->call('save')
        ->assertHasErrors(['amounts.'.dayKey(today()->subDay()->toDateString())]);

    expect(Receipt::query()->count())->toBe(1)
        ->and(Receipt::query()->firstOrFail()->amount)->toBe('17000.00');
});

test('les montants nuls ou négatifs sont refusés', function () {
    ownerUser();
    $driver = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create();
    assign($driver, $vehicle);

    Livewire::actingAs(ownerUser())
        ->test(DailyReceipts::class)
        ->set('amounts.'.dayKey(), '0')
        ->assertHasNoErrors();

    Livewire::actingAs(ownerUser())
        ->test(DailyReceipts::class)
        ->set('amounts.'.dayKey(), '-500')
        ->call('save')
        ->assertHasErrors(['amounts.'.dayKey()]);

    expect(Receipt::query()->count())->toBe(0);
});

test('un jour sans affectation ne peut pas recevoir de recette par une requête truquée', function () {
    ownerUser();
    $driver = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create();
    assign($driver, $vehicle, today()->toDateString());

    $before = today()->subDay()->toDateString();

    Livewire::actingAs(ownerUser())
        ->test(DailyReceipts::class)
        ->set('amounts.'.$before, '17000')
        ->set('amounts.'.dayKey(), '15000')
        ->call('save')
        ->assertHasNoErrors();

    expect(Receipt::query()->count())->toBe(1)
        ->and(Receipt::query()->firstOrFail()->amount)->toBe('15000.00')
        ->and(Receipt::query()->firstOrFail()->received_on->toDateString())->toBe(today()->toDateString());
});

test('le mois ne peut pas être dans le futur et la navigation s\'arrête au mois courant', function () {
    Livewire::actingAs(ownerUser())
        ->test(DailyReceipts::class)
        ->call('nextMonth')
        ->assertSet('month', today()->format('Y-m'))
        ->call('previousMonth')
        ->assertSet('month', today()->subMonth()->format('Y-m'))
        ->call('nextMonth')
        ->assertSet('month', today()->format('Y-m'))
        ->set('month', today()->addMonth()->format('Y-m'))
        ->assertSee('Choisissez un mois valide')
        ->call('save')
        ->assertHasErrors('month');
});

test('une modification de montant est enregistrée après validation et apparaît dans les recettes', function () {
    ownerUser();
    $driver = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create();
    assign($driver, $vehicle);

    $receipt = Receipt::factory()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'amount' => 17000,
        'received_on' => today()->toDateString(),
    ]);
    $receipt->payments()->create(['method' => 'cash', 'amount' => 17000, 'paid_on' => today()->toDateString()]);

    Livewire::actingAs(ownerUser())
        ->test(DailyReceipts::class)
        ->set('driverId', (string) $driver->id)
        ->set('amounts.'.dayKey(), '18000')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('recette(s) mise(s) à jour');

    expect($receipt->refresh()->amount)->toBe('18000.00')
        ->and($receipt->payments()->sum('amount'))->toEqual(18000);

    Livewire::actingAs(ownerUser())
        ->test(ReceiptIndex::class)
        ->assertViewHas('total', '18000.00')
        ->assertSee('18 000 FCFA');
});

test('un montant enregistré alimente le cumul des recettes', function () {
    ownerUser();
    $driver = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create();
    assign($driver, $vehicle);

    Livewire::actingAs(ownerUser())
        ->test(DailyReceipts::class)
        ->set('driverId', (string) $driver->id)
        ->call('saveDayAmount', dayKey(), '17000')
        ->assertHasNoErrors()
        ->assertSee('Recette enregistrée');

    $receipt = Receipt::query()->firstOrFail();

    expect($receipt->driver_id)->toBe($driver->id)
        ->and($receipt->vehicle_id)->toBe($vehicle->id)
        ->and($receipt->amount)->toBe('17000.00');

    Livewire::actingAs(ownerUser())
        ->test(ReceiptIndex::class)
        ->assertViewHas('total', '17000.00')
        ->assertSee('17 000 FCFA');
});

test('les totaux et parts se calculent pendant la saisie', function () {
    ownerUser();
    $driver = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create();
    assign($driver, $vehicle);

    Livewire::actingAs(ownerUser())
        ->test(DailyReceipts::class)
        ->set('amounts.'.dayKey(), '17000')
        ->assertViewHas('entered', 1)
        ->assertViewHas('total', '17000.00')
        ->assertViewHas('driverTotal', '4250.00')
        ->assertViewHas('ownerTotal', '12750.00')
        ->assertSee('4 250 FCFA')
        ->assertSee('12 750 FCFA');
});

test('une recette saisie ici alimente l\'espace du chauffeur', function () {
    $owner = User::factory()->create(['role' => UserRole::Owner]);
    $owner->update(['owner_id' => $owner->id]);
    $driver = Driver::factory()->create(['owner_id' => $owner->id]);
    $vehicle = Vehicle::factory()->create(['owner_id' => $owner->id]);
    assign($driver, $vehicle);
    $account = User::factory()->create(['role' => UserRole::Driver, 'driver_id' => $driver->id, 'owner_id' => $owner->id]);

    Livewire::actingAs($owner)
        ->test(DailyReceipts::class)
        ->set('amounts.'.dayKey(), '17000')
        ->call('save')
        ->assertHasNoErrors();

    Livewire::actingAs($account)
        ->test(DriverSpace::class)
        ->assertViewHas('daysWorked', 1)
        ->assertViewHas('bonus', '4 250 FCFA');
});
