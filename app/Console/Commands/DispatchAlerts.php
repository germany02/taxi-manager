<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AlertCenter;
use Illuminate\Console\Command;

class DispatchAlerts extends Command
{
    protected $signature = 'alerts:dispatch';

    protected $description = 'Synchronise les alertes de chaque espace et envoie les e-mails prévus';

    public function handle(): int
    {
        $owners = User::query()
            ->whereIn('role', [UserRole::Admin, UserRole::Owner])
            ->where('is_active', true)
            ->whereNotNull('owner_id')
            ->orderBy('id')
            ->get();

        foreach ($owners as $owner) {
            AlertCenter::dispatchFor($owner);
        }

        $this->info($owners->count().' espace(s) vérifié(s).');

        return self::SUCCESS;
    }
}
