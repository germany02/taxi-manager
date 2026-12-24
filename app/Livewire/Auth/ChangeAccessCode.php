<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Services\AccessCode;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class ChangeAccessCode extends Component
{
    public string $current_code = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $user = auth()->user();

        if (! $user instanceof User || (! $user->isDriver() && ! $user->isAccountant())) {
            abort(403);
        }
    }

    public function save(): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $this->validate([
            'current_code' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed', Password::defaults()],
        ], [
            'current_code.required' => 'Le code actuel est obligatoire.',
            'password.required' => 'Le nouveau code est obligatoire.',
            'password.min' => 'Le nouveau code doit contenir au moins 8 caractères.',
            'password.confirmed' => 'La confirmation ne correspond pas.',
        ]);

        $current = $validated['current_code'];

        if (! Hash::check($current, $user->password) && ! Hash::check(strtoupper(trim($current)), $user->password)) {
            $this->addError('current_code', 'Le code actuel est incorrect.');

            return;
        }

        $user->update([
            'password' => $validated['password'],
            'must_change_password' => false,
            'access_code_fingerprint' => AccessCode::fingerprint($validated['password']),
        ]);

        session()->flash('status', 'Votre code d\'accès a été modifié.');

        $this->redirect(route($user->homeRoute()));
    }

    public function render(): View
    {
        return view('livewire.auth.change-access-code');
    }
}
