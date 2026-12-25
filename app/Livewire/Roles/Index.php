<?php

namespace App\Livewire\Roles;

use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Index extends Component
{
    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    public function delete(int $roleId): void
    {
        $this->authorizeAdmin();

        $role = Role::query()->withCount('users')->findOrFail($roleId);

        if ($role->is_system) {
            $this->addError('role', 'Un rôle système ne peut pas être supprimé.');

            return;
        }

        if ($role->users_count > 0) {
            $this->addError('role', 'Ce rôle est encore attribué à des utilisateurs.');

            return;
        }

        $role->delete();

        session()->flash('status', 'Le rôle '.$role->name.' a été supprimé.');
    }

    public function render(): View
    {
        return view('livewire.roles.index', [
            'roles' => Role::query()->withCount(['users', 'permissions'])->orderBy('name')->get(),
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
