<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('owner_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('driver_share_percent')->default(25);
            $table->unsignedSmallInteger('insurance_alert_days')->default(30);
            $table->unsignedSmallInteger('inspection_alert_days')->default(30);
            $table->unsignedSmallInteger('license_alert_days')->default(30);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_settings');
    }
};
