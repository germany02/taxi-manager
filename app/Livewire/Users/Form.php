<?php

namespace App\Livewire\Users;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Form extends Component
{
    public ?int $userId = null;

    public string $name = '';

    public string $email = '';

    public string $role = 'manager';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $is_active = true;

    public function mount(?User $user = null): void
    {
        if (! $user instanceof User) {
            return;
        }

        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role->value;
        $this->is_active = $user->is_active;
    }

    public function save(): void
    {
        $passwordRules = $this->userId !== null && $this->password === ''
            ? ['nullable']
            : ['required', 'string', 'min:8', 'confirmed'];

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->userId)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => $passwordRules,
            'is_active' => ['boolean'],
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'email.required' => 'L\'adresse e-mail est obligatoire.',
            'email.email' => 'L\'adresse e-mail n\'est pas valide.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'role.required' => 'Le profil est obligatoire.',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
        ]);

        if ($this->userId !== null) {
            $user = User::query()->findOrFail($this->userId);

            if (! $this->guardAccount($user, $validated['role'], (bool) $validated['is_active'])) {
                return;
            }

            $payload = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'is_active' => $validated['is_active'],
            ];

            if ($validated['password'] !== null && $validated['password'] !== '') {
                $payload['password'] = $validated['password'];
            }

            $user->update($payload);
            $message = 'Compte mis à jour.';
        } else {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'password' => $validated['password'],
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $message = 'Compte créé.';
        }

        session()->flash('status', $message);

        $this->redirect(route('utilisateur'));
    }

    public function render(): View
    {
        return view('livewire.users.form', [
            'roles' => UserRole::cases(),
            'editing' => $this->userId !== null,
        ]);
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
