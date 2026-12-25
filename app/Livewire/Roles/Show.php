<?php

namespace App\Livewire\Roles;

use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Show extends Component
{
    public int $roleId;

    public function mount(Role $role): void
    {
        $actor = auth()->user();

        if (! $actor instanceof User || ! $actor->canManageRoles()) {
            abort(403);
        }

        $this->roleId = $role->id;
    }

    public function render(): View
    {
        $role = Role::query()->with('permissions')->withCount('users')->findOrFail($this->roleId);
        $visibleUsers = in_array($role->system_key, ['admin', 'owner'], true)
            ? $role->users()->orderBy('name')->get()
            : collect();

        return view('livewire.roles.show', [
            'role' => $role,
            'visibleUsers' => $visibleUsers,
            'identitiesHidden' => ! in_array($role->system_key, ['admin', 'owner'], true),
        ]);
    }
}
