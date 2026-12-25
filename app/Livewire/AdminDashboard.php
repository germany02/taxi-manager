<?php

namespace App\Livewire;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class AdminDashboard extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function render(): View
    {
        return view('livewire.admin-dashboard', [
            'ownerCount' => User::query()->where('role', UserRole::Owner)->count(),
            'activeOwnerCount' => User::query()->where('role', UserRole::Owner)->where('is_active', true)->count(),
            'adminCount' => User::query()->where('role', UserRole::Admin)->count(),
            'inactiveOwnerCount' => User::query()->where('role', UserRole::Owner)->where('is_active', false)->count(),
        ]);
    }
}
