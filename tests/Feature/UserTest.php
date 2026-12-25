<?php

use App\Enums\UserRole;
use App\Livewire\Auth\Login;
use App\Livewire\Users\Form;
use App\Livewire\Users\Index;
use App\Models\User;
use Livewire\Livewire;

test('un visiteur est renvoyé vers la connexion', function () {
    $this->get(route('utilisateur'))->assertRedirect(route('login'));
});

test('seul un administrateur gère les utilisateurs', function () {
    $manager = User::factory()->create(['role' => UserRole::Manager]);

    $this->actingAs($manager)
        ->get(route('utilisateur'))
        ->assertForbidden();

    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->get(route('utilisateur'))
        ->assertOk()
        ->assertSee('Utilisateurs')
        ->assertSee('SUIVI DES UTILISATEURS');
});

test('un administrateur crée un propriétaire sans accéder à son activité', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    Livewire::actingAs($admin)
        ->test(Form::class)
        ->set('name', 'Pauline Nzaba')
        ->set('email', 'pauline@acpe.cg')
        ->set('role', UserRole::Owner->value)
        ->set('password', 'secret-pass')
        ->set('password_confirmation', 'secret-pass')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('utilisateur'));

    $created = User::query()->where('email', 'pauline@acpe.cg')->firstOrFail();

    expect($created->role)->toBe(UserRole::Owner)
        ->and($created->owner_id)->toBe($created->id)
        ->and($created->is_active)->toBeTrue();

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->assertSee('Pauline Nzaba');
});

test('un administrateur ne peut pas désactiver son propre compte', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->call('deactivate', $admin->id)
        ->assertHasErrors('account');

    expect($admin->fresh()->is_active)->toBeTrue();
});

test('un compte désactivé ne peut pas se connecter', function () {
    $user = User::factory()->create([
        'is_active' => false,
        'password' => 'password',
    ]);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('authenticate')
        ->assertHasErrors('email');

    $this->assertGuest();
});
