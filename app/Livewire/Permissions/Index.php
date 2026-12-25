<?php

namespace App\Livewire\Permissions;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Index extends Component
{
    public string $roleId = '';

    /** @var array<int, int|string> */
    public array $permissionIds = [];

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    public function updatedRoleId(): void
    {
        $role = Role::query()->find($this->roleId);

        $this->permissionIds = $role instanceof Role
            ? $role->permissions()->pluck('permissions.id')->map(fn ($id): int => (int) $id)->all()
            : [];
    }

    public function assign(): void
    {
        $this->authorizeAdmin();

        $validated = $this->validate([
            'roleId' => ['required', 'exists:roles,id'],
            'permissionIds' => ['array'],
            'permissionIds.*' => ['integer', 'exists:permissions,id'],
        ], [
            'roleId.required' => 'Choisissez un rôle.',
        ]);

        $role = Role::query()->findOrFail((int) $validated['roleId']);

        if ($role->permissions_locked) {
            $this->addError('roleId', 'Les permissions de ce rôle système sont protégées.');

            return;
        }

        $role->permissions()->sync($this->permissionIds);

        session()->flash('status', 'Les permissions du rôle '.$role->name.' ont été mises à jour.');
    }

    public function delete(int $permissionId): void
    {
        $this->authorizeAdmin();

        $permission = Permission::query()->findOrFail($permissionId);

        if ($permission->is_system) {
            $this->addError('permission', 'Une permission système ne peut pas être supprimée.');

            return;
        }

        $permission->delete();

        session()->flash('status', 'La permission '.$permission->name.' a été supprimée.');
    }

    public function render(): View
    {
        $selected = $this->roleId !== '' ? Role::query()->find($this->roleId) : null;

        return view('livewire.permissions.index', [
            'permissions' => Permission::query()->withCount('roles')->orderBy('module')->orderBy('action')->get(),
            'roles' => Role::query()->orderBy('name')->get(),
            'locked' => $selected instanceof Role && $selected->permissions_locked,
        ]);
    }

    private function authorizeAdmin(): void
    {
        $actor = auth()->user();

        if (! $actor instanceof User || ! $actor->canManageRoles()) {
            abort(403);
        }
    }
}
