<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('expenses')->update(['borne_by' => 'owner']);
    }

    public function down(): void
    {
        // Les dépenses restent à la charge du propriétaire.
    }
};
