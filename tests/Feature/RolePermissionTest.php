<?php

use App\Enums\UserRole;
use App\Livewire\Permissions\Form as PermissionForm;
use App\Livewire\Permissions\Index as PermissionIndex;
use App\Livewire\Roles\Form as RoleForm;
use App\Livewire\Roles\Index as RoleIndex;
use App\Livewire\Users\Form as UserForm;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

test('l\'administrateur voit les rubriques rôles et permissions', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->get(route('home'))
        ->assertOk()
        ->assertSee(route('roles'), false)
        ->assertSee(route('permissions'), false);

    $this->actingAs($admin)->get(route('roles'))->assertOk()->assertSee('SUIVI DES RÔLES');
    $this->actingAs($admin)->get(route('permissions'))->assertOk()->assertSee('SUIVI DES PERMISSIONS');
});

test('un propriétaire ne gère pas les rôles ni les permissions', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)->get(route('roles'))->assertForbidden();
    $this->actingAs($owner)->get(route('permissions'))->assertForbidden();
    $this->actingAs($owner)
        ->get(route('home'))
        ->assertOk()
        ->assertDontSee(route('roles'), false)
        ->assertDontSee(route('permissions'), false);
});

test('un administrateur crée un rôle avec sa description', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $permission = Permission::query()->where('slug', 'receipts.view')->firstOrFail();

    Livewire::actingAs($admin)
        ->test(RoleForm::class)
        ->set('name', 'Superviseur')
        ->set('description', 'Consulte uniquement les recettes.')
        ->set('permissionIds', [$permission->id])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('roles'));

    $role = Role::query()->where('name', 'Superviseur')->firstOrFail();

    expect($role->description)->toBe('Consulte uniquement les recettes.')
        ->and($role->permissions()->where('slug', 'receipts.view')->exists())->toBeTrue();
});

test('un rôle système ne peut pas être supprimé', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $role = Role::query()->where('slug', 'owner')->firstOrFail();

    Livewire::actingAs($admin)
        ->test(RoleIndex::class)
        ->call('delete', $role->id)
        ->assertHasErrors('role');

    expect(Role::query()->whereKey($role->id)->exists())->toBeTrue();
});

test('un administrateur ajoute une permission puis l\'associe à un rôle', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $role = Role::query()->where('slug', 'accountant')->firstOrFail();

    Livewire::actingAs($admin)
        ->test(PermissionForm::class)
        ->set('name', 'Consulter les archives')
        ->set('description', 'Lecture des archives.')
        ->set('module', 'archives')
        ->set('action', 'view')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('permissions'));

    $permission = Permission::query()->where('name', 'Consulter les archives')->firstOrFail();

    Livewire::actingAs($admin)
        ->test(PermissionIndex::class)
        ->set('roleId', (string) $role->id)
        ->set('permissionIds', [$permission->id])
        ->call('assign')
        ->assertHasNoErrors();

    expect($role->fresh()->permissions()->whereKey($permission->id)->exists())->toBeTrue();
});

test('le propriétaire attribue un rôle et ses permissions s\'appliquent au compte', function () {
    $owner = User::factory()->owner()->create();
    $view = Permission::query()->where('slug', 'receipts.view')->firstOrFail();
    $role = Role::query()->create([
        'name' => 'Lecteur recettes',
        'slug' => 'lecteur-recettes',
        'description' => 'Consulte les recettes.',
        'is_system' => false,
        'permissions_locked' => false,
    ]);
    $role->permissions()->sync([$view->id]);

    Livewire::actingAs($owner)
        ->test(UserForm::class)
        ->set('name', 'Aline Koumba')
        ->set('email', 'aline.lecteur@acpe.cg')
        ->set('role', 'lecteur-recettes')
        ->set('password', 'secret-pass')
        ->set('password_confirmation', 'secret-pass')
        ->call('save')
        ->assertHasNoErrors();

    $created = User::query()->where('email', 'aline.lecteur@acpe.cg')->firstOrFail();

    expect($created->role_id)->toBe($role->id)
        ->and($created->role)->toBe(UserRole::Manager)
        ->and($created->owner_id)->toBe($owner->id)
        ->and($created->canViewReceipts())->toBeTrue()
        ->and($created->canViewRemittances())->toBeFalse()
        ->and($created->canWriteFinance())->toBeFalse();

    $this->actingAs($created)->get(route('finance.receipts'))->assertOk();
    $this->actingAs($created)->get(route('finance.remittances'))->assertForbidden();
    $this->actingAs($created)->get(route('finance.receipts.daily'))->assertForbidden();
});

test('l\'administrateur consulte les utilisateurs d\'un rôle de plateforme', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Admin Plateforme']);
    $role = Role::query()->where('slug', 'admin')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('roles.show', $role))
        ->assertOk()
        ->assertSee('Admin Plateforme')
        ->assertSee('UTILISATEURS ASSOCIÉS');
});
