<?php

namespace App\Livewire\Users;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AccessScope;
use App\Services\StaffAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Form extends Component
{
    public ?int $userId = null;

    public string $name = '';

    public string $email = '';

    public string $role = 'manager';

    public string $owner_id = '';

    public bool $can_write_finance = false;

    public bool $can_manage_fleet = false;

    public string $password = '';

    public string $password_confirmation = '';

    public bool $is_active = true;

    public function mount(?User $user = null): void
    {
        $actor = auth()->user();

        if (! $actor instanceof User || ! $actor->canManageUsers()) {
            abort(403);
        }

        if (! $user instanceof User) {
            $this->role = $actor->isOwner() ? UserRole::Accountant->value : UserRole::Owner->value;
            $this->owner_id = $actor->isOwner() ? (string) $actor->id : '';

            return;
        }

        $this->authorizeManagedUser($user);

        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role->value;
        $this->owner_id = $user->owner_id !== null ? (string) $user->owner_id : '';
        $this->can_write_finance = $user->permission('can_write_finance');
        $this->can_manage_fleet = $user->permission('can_manage_fleet');
        $this->is_active = $user->is_active;
    }

    public function save(): void
    {
        $actor = auth()->user();

        if (! $actor instanceof User || ! $actor->canManageUsers()) {
            abort(403);
        }

        $creatingAccountant = $this->userId === null && $this->role === UserRole::Accountant->value;
        $passwordRules = $creatingAccountant || ($this->userId !== null && $this->password === '')
            ? ['nullable']
            : ['required', 'string', 'min:8', 'confirmed'];

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->userId)],
            'role' => ['required', Rule::in($this->allowedRoles($this->userId !== null ? User::query()->find($this->userId) : null))],
            'owner_id' => [$this->ownerRequired() ? 'required' : 'nullable', 'exists:users,id'],
            'password' => $passwordRules,
            'is_active' => ['boolean'],
            'can_write_finance' => ['boolean'],
            'can_manage_fleet' => ['boolean'],
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'email.required' => 'L\'adresse e-mail est obligatoire.',
            'email.email' => 'L\'adresse e-mail n\'est pas valide.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'role.required' => 'Le profil est obligatoire.',
            'role.in' => 'Ce profil n\'est pas autorisé.',
            'owner_id.required' => 'Le propriétaire est obligatoire.',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
        ]);

        $role = UserRole::from($validated['role']);
        $ownerId = $this->resolvedOwnerId($actor, $role, $validated['owner_id'] ?? null);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $role,
            'owner_id' => $ownerId,
            'driver_id' => $role === UserRole::Driver && $this->userId !== null
                ? User::query()->whereKey($this->userId)->value('driver_id')
                : null,
            'permissions' => $role === UserRole::Accountant ? [
                'can_write_finance' => (bool) $this->can_write_finance,
                'can_manage_fleet' => (bool) $this->can_manage_fleet,
            ] : null,
            'is_active' => $this->userId !== null ? (bool) $validated['is_active'] : true,
        ];

        $issuedCode = null;

        if ($creatingAccountant) {
            $issued = StaffAccess::issue();
            $payload['password'] = $issued['password'];
            $payload['must_change_password'] = true;
            $payload['access_code_fingerprint'] = $issued['access_code_fingerprint'];
            $issuedCode = $issued['code'];
        } elseif (($validated['password'] ?? '') !== '') {
            $payload['password'] = $validated['password'];
        }

        if ($this->userId !== null) {
            $user = User::query()->findOrFail($this->userId);
            $this->authorizeManagedUser($user);

            if (! $this->guardAccount($user, $role->value, (bool) $payload['is_active'])) {
                return;
            }

            $user->update($payload);

            if ($role === UserRole::Owner) {
                $user->update(['owner_id' => $user->id]);
            }

            $message = 'Compte mis à jour.';
        } else {
            $payload['email_verified_at'] = now();
            $user = User::query()->create($payload);

            if ($role === UserRole::Owner) {
                $user->update(['owner_id' => $user->id]);
            }

            $message = $issuedCode !== null
                ? 'Compte comptable créé. Communiquez le code d\'accès au comptable.'
                : 'Compte créé.';
        }

        session()->flash('status', $message);

        if ($issuedCode !== null) {
            session()->flash('access_code', $issuedCode);
            session()->flash('access_email', $validated['email']);
        }

        $this->redirect(route('utilisateur'));
    }

    public function resetAccessCode(): void
    {
        $actor = auth()->user();

        if (! $actor instanceof User || ! $actor->canManageUsers() || $this->userId === null) {
            abort(403);
        }

        $user = User::query()->findOrFail($this->userId);
        $this->authorizeManagedUser($user);

        if (! $user->usesAccessCode()) {
            abort(403);
        }

        $code = StaffAccess::reset($user);

        session()->flash('status', 'Un nouveau code d\'accès a été généré.');
        session()->flash('access_code', $code);
        session()->flash('access_email', $user->email);

        $this->redirect(route('utilisateur'));
    }

    public function render(): View
    {
        $actor = auth()->user();
        $editingUser = $this->userId !== null ? User::query()->find($this->userId) : null;

        return view('livewire.users.form', [
            'roles' => collect(UserRole::cases())->filter(fn (UserRole $role): bool => in_array($role->value, $this->allowedRoles($editingUser), true))->values(),
            'owners' => $actor instanceof User && $actor->isAdmin() ? AccessScope::owners() : collect(),
            'editing' => $this->userId !== null,
            'canChooseOwner' => $actor instanceof User && $actor->isAdmin(),
            'generatesAccessCode' => $this->role === UserRole::Accountant->value && $this->userId === null,
            'usesAccessCode' => $editingUser instanceof User && $editingUser->usesAccessCode(),
        ]);
    }

    /**
     * @return list<string>
     */
    private function allowedRoles(?User $editingUser = null): array
    {
        $actor = auth()->user();

        if ($editingUser instanceof User && $editingUser->isDriver()) {
            return [UserRole::Driver->value];
        }

        if ($actor instanceof User && $actor->isOwner()) {
            return [UserRole::Accountant->value, UserRole::Manager->value];
        }

        $roles = [];

        foreach (UserRole::cases() as $role) {
            if ($role !== UserRole::Driver) {
                $roles[] = $role->value;
            }
        }

        return $roles;
    }

    private function ownerRequired(): bool
    {
        return in_array($this->role, [UserRole::Driver->value, UserRole::Accountant->value, UserRole::Manager->value], true);
    }

    private function resolvedOwnerId(User $actor, UserRole $role, mixed $ownerId): ?int
    {
        if ($role === UserRole::Admin) {
            return null;
        }

        if ($role === UserRole::Owner) {
            return $this->userId;
        }

        if ($actor->isOwner()) {
            return $actor->id;
        }

        return is_numeric($ownerId) ? (int) $ownerId : null;
    }

    private function authorizeManagedUser(User $user): void
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            abort(403);
        }

        if ($actor->isAdmin()) {
            return;
        }

        if ($actor->isOwner() && $user->owner_id === $actor->id && ! $user->isAdmin() && ! $user->isOwner()) {
            return;
        }

        abort(403);
    }

    private function guardAccount(User $user, string $role, bool $active): bool
    {
        if ($user->is(auth()->user()) && ! $active) {
            $this->addError('is_active', 'Vous ne pouvez pas désactiver votre propre compte.');

            return false;
        }

        $remainsAdmin = $role === UserRole::Admin->value && $active;

        if ($user->role === UserRole::Admin && ! $remainsAdmin && ! User::hasAnotherActiveAdmin($user)) {
            $this->addError('role', 'Le dernier administrateur actif doit rester en place.');

            return false;
        }

        return true;
    }
}
