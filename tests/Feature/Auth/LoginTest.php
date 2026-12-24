<?php

use App\Livewire\Auth\Login;
use App\Models\User;
use Livewire\Livewire;

test('les visiteurs sont redirigés vers la connexion', function () {
    $this->get(route('home'))
        ->assertRedirect(route('login'));
});

test('la page de connexion s\'affiche', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Connexion')
        ->assertSee('Se connecter');
});

test('un utilisateur déjà connecté n\'accède plus au formulaire', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('login'))
        ->assertRedirect(route('home'));
});

test('des identifiants incorrects sont refusés', function () {
    $user = User::factory()->create();

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'mauvais-mot-de-passe')
        ->call('authenticate')
        ->assertHasErrors(['email']);

    $this->assertGuest();
});

test('les tentatives de connexion sont limitées', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'mauvais-mot-de-passe')
            ->call('authenticate')
            ->assertHasErrors(['email']);
    }

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('authenticate')
        ->assertHasErrors(['email']);

    $this->assertGuest();
});

test('un utilisateur peut ouvrir une session', function () {
    $user = User::factory()->create();

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('authenticate')
        ->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($user);
});

test('un utilisateur connecté peut se déconnecter', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
