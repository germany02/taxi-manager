<?php

namespace App\Livewire\Concerns;

use App\Models\User;

trait EnsuresFleetWrite
{
    public function bootEnsuresFleetWrite(): void
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $user->canWriteFleet()) {
            abort(403);
        }
    }
}
