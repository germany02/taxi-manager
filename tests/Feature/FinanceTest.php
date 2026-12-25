<?php

use App\Enums\ExpenseBearer;
use App\Enums\ExpenseCategory;
use App\Livewire\Finance\ReceiptForm;
use App\Livewire\Finance\RemittanceForm;
use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Receipt;
use App\Models\Vehicle;
use App\Services\FinanceSummary;
use App\Services\RevenueSplit;
use Livewire\Livewire;

test('la répartition est de 25 % pour le chauffeur et 75 % pour le propriétaire', function () {
    expect(RevenueSplit::of(10_000))->toBe([
        'driver' => '2500.00',
        'owner' => '7500.00',
    ]);

    expect(RevenueSplit::of('100.01'))->toBe([
        'driver' => '25.00',
        'owner' => '75.01',
    ]);
});

test('une recette enregistre les parts et les paiements', function () {
    $user = ownerUser();
    $driver = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create();
    Assignment::query()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'started_on' => now()->subMonth()->toDateString(),
    ]);
    $receipt = Receipt::factory()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'amount' => 10000,
        'received_on' => now()->toDateString(),
    ]);

    Livewire::actingAs($user)
        ->test(ReceiptForm::class, ['receipt' => $receipt])
        ->set('amount', '20000')
        ->set('payments', [['method' => 'cash', 'amount' => '8000']])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $receipt->refresh()->load('payments');

    expect($receipt->driver_id)->toBe($driver->id)
        ->and($receipt->vehicle_id)->toBe($vehicle->id)
        ->and($receipt->amount)->toBe('20000.00')
        ->and($receipt->driver_share)->toBe('5000.00')
        ->and($receipt->owner_share)->toBe('15000.00')
        ->and($receipt->payments)->toHaveCount(1)
        ->and($receipt->payments->first()->amount)->toBe('8000.00');
});

test('un versement partiel laisse un reste sur les 75 % de la recette', function () {
    $user = ownerUser();
    $driver = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create();
    Assignment::query()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'started_on' => now()->subMonth()->toDateString(),
    ]);
    $receipt = Receipt::factory()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'amount' => 10_000,
        'received_on' => now()->toDateString(),
    ]);

    Livewire::actingAs($user)
        ->test(RemittanceForm::class)
        ->set('driver_id', (string) $driver->id)
        ->set('amount', '5000')
        ->set('remitted_on', now()->toDateString())
        ->call('save')
        ->assertHasNoErrors();

    expect($receipt->fresh()->remainingToRemit())->toBe('2500.00')
        ->and($receipt->fresh()->dailyDue())->toBe('7500.00');
});

test('les dépenses du propriétaire réduisent sa part nette sans toucher les 25 %', function () {
    ownerUser();
    $driver = Driver::factory()->create();
    $vehicle = Vehicle::factory()->create();
    $receipt = Receipt::factory()->create([
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'amount' => 10_000,
        'received_on' => now()->toDateString(),
    ]);

    $repair = Expense::factory()->create([
        'vehicle_id' => $vehicle->id,
        'amount' => 1_000,
        'category' => ExpenseCategory::Repair,
        'borne_by' => ExpenseBearer::Driver,
        'spent_on' => now()->toDateString(),
    ]);

    Expense::factory()->create([
        'vehicle_id' => $vehicle->id,
        'amount' => 500,
        'category' => ExpenseCategory::Fuel,
        'borne_by' => ExpenseBearer::Driver,
        'spent_on' => now()->toDateString(),
    ]);

    $summary = FinanceSummary::between(now()->startOfDay(), now()->endOfDay());

    expect($repair->fresh()->borne_by)->toBe(ExpenseBearer::Owner)
        ->and($receipt->fresh()->driver_share)->toBe('2500.00')
        ->and($summary->driverShares)->toBe(2500.0)
        ->and($summary->ownerNet)->toBe(6000.0)
        ->and($summary->driverExpenses)->toBe(0.0)
        ->and($summary->due)->toBe(7500.0)
        ->and($summary->missingDaily)->toBeFalse();
});

test('les pages financières exigent une connexion et le rapport s\'exporte', function () {
    $this->get(route('finance'))->assertRedirect(route('login'));

    $user = ownerUser();

    $this->actingAs($user)
        ->get(route('finance'))
        ->assertOk()
        ->assertSee('Suivi financier')
        ->assertSee('Versements au propriétaire')
        ->assertSee('75 % des recettes de la période')
        ->assertSee('RECETTES PAR CHAUFFEUR');

    $this->actingAs($user)
        ->get(route('finance.report'))
        ->assertOk()
        ->assertSee('Rapport financier')
        ->assertSee('Versements au propriétaire')
        ->assertSee('75 % des recettes de la période')
        ->assertDontSee('Versements reçus');

    $this->actingAs($user)
        ->get(route('finance.report.export', ['format' => 'pdf']))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('finance.report.export', ['format' => 'xlsx']))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('finance.report.export', [
            'format' => 'pdf',
            'period' => 'custom',
            'from' => '2026-02-02',
            'to' => '2026-01-01',
        ]))
        ->assertRedirect(route('finance.report'));
});
