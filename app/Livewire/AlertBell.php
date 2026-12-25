<?php

namespace App\Livewire;

use App\Models\OwnerAlert;
use App\Models\User;
use App\Services\AlertCenter;
use App\Services\OwnerSettings;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class AlertBell extends Component
{
    public function mount(): void
    {
        AlertCenter::syncCurrentUser();
    }

    #[On('alerts-updated')]
    public function refreshBell(): void
    {
        //
    }

    public function render(): View
    {
        $user = auth()->user();
        $visible = $user instanceof User
            && ! $user->isDriver()
            && $user->canViewFleet()
            && OwnerSettings::for($user->owner_id)->alert_platform_enabled;

        return view('livewire.alert-bell', [
            'visible' => $visible,
            'unreadCount' => $visible ? OwnerAlert::query()->unread()->count() : 0,
            'alerts' => $visible
                ? OwnerAlert::query()->active()->orderByDesc('id')->limit(5)->get()
                : collect(),
        ]);
    }
}
