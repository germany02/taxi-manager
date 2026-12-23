<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('status')->index();
            $table->timestamps();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('plate')->unique();
            $table->string('label');
            $table->string('status')->index();
            $table->timestamps();
        });

        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->date('occurred_on')->index();
            $table->timestamps();
        });

        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->decimal('amount', 12, 2);
            $table->date('received_on')->index();
            $table->string('label')->nullable();
            $table->timestamps();
        });

        Schema::create('remittances', function (Blueprint $table) {
            $table->id();
            $table->decimal('amount', 12, 2);
            $table->date('remitted_on')->index();
            $table->string('label')->nullable();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->decimal('amount', 12, 2);
            $table->date('spent_on')->index();
            $table->string('label')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('remittances');
        Schema::dropIfExists('receipts');
        Schema::dropIfExists('trips');
        Schema::dropIfExists('vehicles');
        Schema::dropIfExists('drivers');
    }
};
