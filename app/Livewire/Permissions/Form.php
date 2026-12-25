<?php

namespace App\Livewire\Permissions;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Form extends Component
{
    public ?int $permissionId = null;

    public string $name = '';

    public string $description = '';

    public string $module = 'fleet';

    public string $action = 'view';

    public function mount(?Permission $permission = null): void
    {
        $this->authorizeAdmin();

        if (! $permission instanceof Permission) {
            return;
        }

        $this->permissionId = $permission->id;
        $this->name = $permission->name;
        $this->description = (string) $permission->description;
        $this->module = $permission->module;
        $this->action = $permission->action;
    }

    public function save(): void
    {
        $this->authorizeAdmin();

        $permission = $this->permissionId !== null ? Permission::query()->findOrFail($this->permissionId) : null;

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('permissions', 'name')->ignore($this->permissionId)],
            'description' => ['nullable', 'string', 'max:255'],
            'module' => ['required', 'string', 'max:50'],
            'action' => ['required', Rule::in(['view', 'create', 'update', 'delete'])],
        ], [
            'name.required' => 'Le nom de la permission est obligatoire.',
            'name.unique' => 'Ce nom de permission est déjà utilisé.',
            'action.in' => 'L\'action doit être consulter, ajouter, modifier ou supprimer.',
        ]);

        if ($permission instanceof Permission) {
            $permission->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?: null,
                'module' => $permission->is_system ? $permission->module : $validated['module'],
                'action' => $permission->is_system ? $permission->action : $validated['action'],
            ]);
        } else {
            $slug = Str::slug($validated['module']).'.'.$validated['action'];

            if (Permission::query()->where('slug', $slug)->exists()) {
                $slug = Str::slug($validated['name']);
            }

            Permission::query()->create([
                'name' => $validated['name'],
                'slug' => $slug,
                'description' => $validated['description'] ?: null,
                'module' => $validated['module'],
                'action' => $validated['action'],
                'is_system' => false,
            ]);
        }

        session()->flash('status', $this->permissionId !== null ? 'Permission mise à jour.' : 'Permission créée.');

        $this->redirect(route('permissions'));
    }

    public function render(): View
    {
        $permission = $this->permissionId !== null ? Permission::query()->find($this->permissionId) : null;

        return view('livewire.permissions.form', [
            'editing' => $this->permissionId !== null,
            'locked' => $permission instanceof Permission && $permission->is_system,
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
