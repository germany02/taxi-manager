<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('email');
            $table->foreignId('owner_id')->nullable()->after('driver_id')->constrained('users')->nullOnDelete();
            $table->json('permissions')->nullable()->after('owner_id');
        });

        foreach (['drivers', 'vehicles', 'assignments', 'trips', 'receipts', 'remittances', 'expenses'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('owner_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            });
        }

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropUnique(['plate']);
            $table->unique(['owner_id', 'plate']);
        });

        Schema::table('drivers', function (Blueprint $table) {
            $table->dropUnique(['license_number']);
            $table->unique(['owner_id', 'license_number']);
        });

        Schema::create('driver_bonuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('granted_on')->index();
            $table->string('label')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_bonuses');

        Schema::table('drivers', function (Blueprint $table) {
            $table->dropUnique(['owner_id', 'license_number']);
            $table->unique('license_number');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropUnique(['owner_id', 'plate']);
            $table->unique('plate');
        });

        foreach (['expenses', 'remittances', 'receipts', 'trips', 'assignments', 'vehicles', 'drivers'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('owner_id');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'permissions']);
        });
    }
};
