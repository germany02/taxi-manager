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

test('un administrateur crée un compte', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $owner = User::factory()->create(['role' => UserRole::Owner]);
    $owner->update(['owner_id' => $owner->id]);

    Livewire::actingAs($admin)
        ->test(Form::class)
        ->set('name', 'Aline Koumba')
        ->set('email', 'aline@acpe.cg')
        ->set('role', UserRole::Accountant->value)
        ->set('owner_id', (string) $owner->id)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('utilisateur'));

    $created = User::query()->where('email', 'aline@acpe.cg')->firstOrFail();

    expect($created->role)->toBe(UserRole::Accountant)
        ->and($created->owner_id)->toBe($owner->id)
        ->and($created->is_active)->toBeTrue()
        ->and($created->must_change_password)->toBeTrue()
        ->and($created->canWriteFinance())->toBeFalse()
        ->and(session('access_code'))->not->toBeEmpty();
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
