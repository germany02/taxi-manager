<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->string('phone')->default('');
            $table->string('email')->nullable();
            $table->string('address')->default('');
            $table->string('city')->default('');
            $table->string('license_number')->nullable()->unique();
            $table->string('license_category')->default('B');
            $table->date('license_issued_on')->nullable();
            $table->date('license_expires_on')->nullable();
        });

        DB::table('drivers')->where('status', 'pending')->update(['status' => 'unavailable']);

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->date('started_on');
            $table->date('ended_on')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignments');

        Schema::table('drivers', function (Blueprint $table) {
            $table->dropUnique(['license_number']);
            $table->dropColumn([
                'phone',
                'email',
                'address',
                'city',
                'license_number',
                'license_category',
                'license_issued_on',
                'license_expires_on',
            ]);
        });
    }
};
