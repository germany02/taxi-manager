<?php

use App\Services\RoleCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('users')->where('role', 'admin')->whereNull('owner_id')->get(['id']) as $admin) {
            DB::table('users')->where('id', $admin->id)->update(['owner_id' => $admin->id]);
        }

        RoleCatalog::seed();

        DB::table('roles')->where('slug', 'admin')->update([
            'description' => 'Gère la plateforme et les comptes propriétaires, et exploite uniquement son propre espace.',
        ]);
    }

    public function down(): void
    {
        //
    }
};
