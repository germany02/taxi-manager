<?php

namespace App\Livewire;

use App\Enums\ExpenseCategory;
use App\Models\User;
use App\Services\OwnerSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class Settings extends Component
{
    public string $name = '';

    public string $email = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $driver_share_percent = '25';

    public string $insurance_alert_days = '30';

    public string $inspection_alert_days = '30';

    public string $license_alert_days = '30';

    public bool $alert_email_enabled = true;

    public bool $alert_platform_enabled = true;

    public function mount(): void
    {
        $user = $this->actor();

        $this->name = $user->name;
        $this->email = $user->email;

        if ($user->hasOwnSpace()) {
            $settings = OwnerSettings::for($user->owner_id);
            $this->driver_share_percent = (string) $settings->driver_share_percent;
            $this->insurance_alert_days = (string) $settings->insurance_alert_days;
            $this->inspection_alert_days = (string) $settings->inspection_alert_days;
            $this->license_alert_days = (string) $settings->license_alert_days;
            $this->alert_email_enabled = $settings->alert_email_enabled;
            $this->alert_platform_enabled = $settings->alert_platform_enabled;
        }
    }

    public function saveAccount(): void
    {
        $user = $this->actor();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'email.required' => 'L\'adresse e-mail est obligatoire.',
            'email.email' => 'L\'adresse e-mail n\'est pas valide.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
        ]);

        $user->update($validated);

        session()->flash('status', 'Votre compte a été mis à jour.');
    }

    public function savePassword(): void
    {
        $user = $this->actor();

        if ($user->usesAccessCode()) {
            abort(403);
        }

        $validated = $this->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ], [
            'current_password.required' => 'Le mot de passe actuel est obligatoire.',
            'password.required' => 'Le nouveau mot de passe est obligatoire.',
            'password.confirmed' => 'La confirmation ne correspond pas.',
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            $this->addError('current_password', 'Le mot de passe actuel est incorrect.');

            return;
        }

        $user->update(['password' => $validated['password']]);

        $this->reset(['current_password', 'password', 'password_confirmation']);

        session()->flash('status', 'Votre mot de passe a été modifié.');
    }

    public function saveSpace(): void
    {
        $user = $this->actor();

        if (! $user->hasOwnSpace() || $user->owner_id === null) {
            abort(403);
        }

        $validated = $this->validate([
            'driver_share_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'insurance_alert_days' => ['required', 'integer', 'min:1', 'max:365'],
            'inspection_alert_days' => ['required', 'integer', 'min:1', 'max:365'],
            'license_alert_days' => ['required', 'integer', 'min:1', 'max:365'],
            'alert_email_enabled' => ['boolean'],
            'alert_platform_enabled' => ['boolean'],
        ], [
            'driver_share_percent.required' => 'La part du chauffeur est obligatoire.',
            'driver_share_percent.integer' => 'La part du chauffeur doit être un nombre entier.',
            'driver_share_percent.min' => 'La part du chauffeur doit être comprise entre 0 et 100.',
            'driver_share_percent.max' => 'La part du chauffeur doit être comprise entre 0 et 100.',
            'insurance_alert_days.required' => 'Le délai d\'alerte d\'assurance est obligatoire.',
            'inspection_alert_days.required' => 'Le délai d\'alerte de visite technique est obligatoire.',
            'license_alert_days.required' => 'Le délai d\'alerte de permis est obligatoire.',
            'insurance_alert_days.min' => 'Le délai d\'alerte doit être d\'au moins 1 jour.',
            'inspection_alert_days.min' => 'Le délai d\'alerte doit être d\'au moins 1 jour.',
            'license_alert_days.min' => 'Le délai d\'alerte doit être d\'au moins 1 jour.',
            'insurance_alert_days.max' => 'Le délai d\'alerte ne peut pas dépasser 365 jours.',
            'inspection_alert_days.max' => 'Le délai d\'alerte ne peut pas dépasser 365 jours.',
            'license_alert_days.max' => 'Le délai d\'alerte ne peut pas dépasser 365 jours.',
        ]);

        OwnerSettings::saveFor($user->owner_id, [
            'driver_share_percent' => (int) $validated['driver_share_percent'],
            'insurance_alert_days' => (int) $validated['insurance_alert_days'],
            'inspection_alert_days' => (int) $validated['inspection_alert_days'],
            'license_alert_days' => (int) $validated['license_alert_days'],
            'alert_email_enabled' => (bool) $validated['alert_email_enabled'],
            'alert_platform_enabled' => (bool) $validated['alert_platform_enabled'],
        ]);

        session()->flash('status', 'Les paramètres de votre espace ont été enregistrés.');
    }

    public function render(): View
    {
        $user = $this->actor();
        $driverShare = (int) $this->driver_share_percent;

        return view('livewire.settings', [
            'user' => $user,
            'canManageSpace' => $user->hasOwnSpace(),
            'usesAccessCode' => $user->usesAccessCode(),
            'ownerShare' => max(0, min(100, 100 - $driverShare)),
            'categories' => ExpenseCategory::cases(),
            'currency' => 'FCFA',
        ]);
    }

    private function actor(): User
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->isDriver()) {
            abort(403);
        }

        return $user;
    }
}
