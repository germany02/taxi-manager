<?php

use App\Enums\ExpenseBearer;
use App\Enums\ExpenseCategory;
use App\Livewire\Finance\ExpenseIndex;
use App\Models\Expense;
use App\Models\User;
use App\Models\Vehicle;
use Livewire\Livewire;

test('la page des dépenses s\'affiche', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('finance.expenses'))
        ->assertOk()
        ->assertSee('SUIVI DES DÉPENSES')
        ->assertSee('Nouvelle dépense');
});

test('les filtres de dépenses réduisent la liste et les totaux', function () {
    $vehicle = Vehicle::factory()->create(['plate' => 'BZ-9000-AA']);
    $other = Vehicle::factory()->create();

    Expense::factory()->create([
        'vehicle_id' => $vehicle->id,
        'category' => ExpenseCategory::Fuel,
        'borne_by' => ExpenseBearer::Owner,
        'amount' => 35000,
        'label' => 'Carburant',
        'spent_on' => today()->toDateString(),
    ]);
    Expense::factory()->create([
        'vehicle_id' => $other->id,
        'category' => ExpenseCategory::Tires,
        'borne_by' => ExpenseBearer::Owner,
        'amount' => 11000,
        'label' => 'Achat Pneu',
        'spent_on' => today()->toDateString(),
    ]);

    Livewire::actingAs(User::factory()->create())
        ->test(ExpenseIndex::class)
        ->assertSee('Carburant')
        ->assertSee('Achat Pneu')
        ->assertViewHas('total', '46000.00')
        ->set('search', 'Pneu')
        ->assertSee('Achat Pneu')
        ->assertViewHas('total', '11000.00')
        ->call('resetFilters')
        ->call('filterCategory', 'fuel')
        ->assertSee('Carburant')
        ->assertDontSee('Achat Pneu')
        ->assertViewHas('ownerTotal', '35000.00');
});
