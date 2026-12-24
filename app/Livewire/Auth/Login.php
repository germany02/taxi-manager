<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function authenticate(): void
    {
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'L\'adresse e-mail est obligatoire.',
            'email.email' => 'L\'adresse e-mail n\'est pas valide.',
            'password.required' => 'Le mot de passe ou le code d\'accès est obligatoire.',
        ]);

        $this->ensureIsNotRateLimited();

        $login = trim($this->email);

        if (! $this->attemptLogin($login)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => 'Ces identifiants ne correspondent pas à nos enregistrements.',
            ]);
        }

        $user = Auth::user();

        if ($user instanceof User && ! $user->is_active) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Ce compte est désactivé.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        session()->regenerate();

        if ($user instanceof User && $user->must_change_password) {
            $this->redirect(route('access.change'));

            return;
        }

        $home = $user instanceof User ? $user->homeRoute() : 'home';

        $this->redirectIntended(route($home));
    }

    private function attemptLogin(string $login): bool
    {
        $candidates = array_values(array_unique([$this->password, strtoupper(trim($this->password))]));

        foreach ($candidates as $password) {
            if (Auth::attempt(['email' => $login, 'password' => $password], $this->remember)) {
                return true;
            }
        }

        return false;
    }

    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => "Trop de tentatives. Réessayez dans {$seconds} secondes.",
        ]);
    }

    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email).'|'.request()->ip());
    }

    public function render(): View
    {
        return view('livewire.auth.login');
    }
}
