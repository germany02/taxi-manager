<?php

namespace App\Livewire\Roles;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Form extends Component
{
    public ?int $roleId = null;

    public string $name = '';

    public string $description = '';

    /** @var array<int, int|string> */
    public array $permissionIds = [];

    public function mount(?Role $role = null): void
    {
        $this->authorizeAdmin();

        if (! $role instanceof Role) {
            return;
        }

        $this->roleId = $role->id;
        $this->name = $role->name;
        $this->description = (string) $role->description;
        $this->permissionIds = $role->permissions()->pluck('permissions.id')->map(fn ($id): int => (int) $id)->all();
    }

    public function save(): void
    {
        $this->authorizeAdmin();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($this->roleId)],
            'description' => ['nullable', 'string', 'max:255'],
            'permissionIds' => ['array'],
            'permissionIds.*' => ['integer', 'exists:permissions,id'],
        ], [
            'name.required' => 'Le nom du rôle est obligatoire.',
            'name.unique' => 'Ce nom de rôle est déjà utilisé.',
        ]);

        if ($this->roleId !== null) {
            $role = Role::query()->findOrFail($this->roleId);
            $role->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?: null,
                'slug' => $role->is_system ? $role->slug : Role::uniqueSlug($validated['name'], $role->id),
            ]);
        } else {
            $role = Role::query()->create([
                'name' => $validated['name'],
                'slug' => Role::uniqueSlug($validated['name']),
                'description' => $validated['description'] ?: null,
                'is_system' => false,
                'permissions_locked' => false,
            ]);
        }

        if (! $role->permissions_locked) {
            $role->permissions()->sync($this->permissionIds);
        }

        session()->flash('status', $this->roleId !== null ? 'Rôle mis à jour.' : 'Rôle créé.');

        $this->redirect(route('roles'));
    }

    public function render(): View
    {
        $role = $this->roleId !== null ? Role::query()->find($this->roleId) : null;

        return view('livewire.roles.form', [
            'editing' => $this->roleId !== null,
            'locked' => $role instanceof Role && $role->permissions_locked,
            'permissions' => Permission::query()->orderBy('module')->orderBy('action')->get()->groupBy('module'),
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
