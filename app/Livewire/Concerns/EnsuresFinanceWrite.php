<?php

namespace App\Livewire\Concerns;

use App\Models\User;

trait EnsuresFinanceWrite
{
    public function bootEnsuresFinanceWrite(): void
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $user->canWriteFinance()) {
            abort(403);
        }
    }
}
