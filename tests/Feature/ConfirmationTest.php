<?php

test('la plateforme affiche la fenêtre de confirmation et les actions demandent une validation', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('Confirmer la connexion à Taxi Manager ?', false);

    $owner = ownerUser();

    $this->actingAs($owner)
        ->get(route('drivers.create'))
        ->assertOk()
        ->assertSee('Enregistrer cette nouvelle fiche chauffeur ?', false)
        ->assertSee('id="tm-confirm"', false);

    $this->actingAs($owner)
        ->get(route('finance.receipts.daily'))
        ->assertOk()
        ->assertSee('Enregistrer les recettes saisies pour ce mois ?', false)
        ->assertDontSee('wire:model.blur="amounts.', false);

    $this->actingAs($owner)
        ->get(route('finance.expenses.create'))
        ->assertOk()
        ->assertSee('Enregistrer cette dépense ?', false)
        ->assertSee('wire:click="chooseCategory(', false)
        ->assertSee('origin.hasAttribute(\'data-confirm\')', false);

    $this->actingAs($owner)
        ->get(route('finance.remittances.create'))
        ->assertOk()
        ->assertSee('Enregistrer ce versement ?', false);
});
