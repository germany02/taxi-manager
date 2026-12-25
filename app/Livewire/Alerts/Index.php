<?php

namespace App\Livewire\Alerts;

use App\Models\OwnerAlert;
use App\Models\User;
use App\Services\AlertCenter;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Index extends Component
{
    public function mount(): void
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->isDriver() || ! $user->canViewFleet()) {
            abort(403);
        }

        AlertCenter::syncCurrentUser();
    }

    public function markRead(int $alertId): void
    {
        $alert = OwnerAlert::query()->active()->findOrFail($alertId);
        $alert->update(['read_at' => now()]);
        $this->dispatch('alerts-updated');
    }

    public function markAllRead(): void
    {
        OwnerAlert::query()->unread()->update(['read_at' => now()]);
        $this->dispatch('alerts-updated');
    }

    public function refreshAlerts(): void
    {
        $user = auth()->user();

        if ($user instanceof User && $user->hasOwnSpace()) {
            AlertCenter::dispatchFor($user);
            session()->flash('status', 'Les alertes ont été vérifiées. Un e-mail part si l\'envoi est activé et qu\'une alerte n\'a pas encore été envoyée aujourd\'hui.');

            return;
        }

        AlertCenter::syncCurrentUser();
        session()->flash('status', 'Les alertes de la plateforme ont été actualisées.');
    }

    public function render(): View
    {
        return view('livewire.alerts.index', [
            'alerts' => OwnerAlert::query()->active()->orderByDesc('id')->get(),
            'canDispatch' => auth()->user()?->hasOwnSpace() ?? false,
        ]);
    }
}
