<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('owner_settings', function (Blueprint $table) {
            $table->boolean('alert_email_enabled')->default(true)->after('license_alert_days');
            $table->boolean('alert_platform_enabled')->default(true)->after('alert_email_enabled');
        });

        Schema::create('owner_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('fingerprint');
            $table->string('tone')->default('warning');
            $table->string('title');
            $table->string('message');
            $table->string('url')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('emailed_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['owner_id', 'fingerprint']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_alerts');

        Schema::table('owner_settings', function (Blueprint $table) {
            $table->dropColumn(['alert_email_enabled', 'alert_platform_enabled']);
        });
    }
};
