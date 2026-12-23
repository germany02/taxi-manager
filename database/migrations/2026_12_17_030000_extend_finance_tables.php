<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->foreignId('driver_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->after('driver_id')->constrained()->nullOnDelete();
            $table->decimal('driver_share', 12, 2)->default(0)->after('amount');
            $table->decimal('owner_share', 12, 2)->default(0)->after('driver_share');
            $table->unique(['driver_id', 'vehicle_id', 'received_on']);
        });

        Schema::table('remittances', function (Blueprint $table) {
            $table->foreignId('receipt_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->nullable()->after('receipt_id')->constrained()->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->after('driver_id')->constrained()->nullOnDelete();
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('vehicle_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('category')->default('other')->after('amount');
            $table->string('borne_by')->default('owner')->after('category');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->constrained()->cascadeOnDelete();
            $table->string('method');
            $table->decimal('amount', 12, 2);
            $table->date('paid_on');
            $table->timestamps();
        });

        foreach (DB::table('receipts')->get() as $receipt) {
            $cents = (int) round(((float) $receipt->amount) * 100);
            $driver = intdiv($cents * 25, 100);
            $owner = $cents - $driver;

            DB::table('receipts')->where('id', $receipt->id)->update([
                'driver_share' => number_format($driver / 100, 2, '.', ''),
                'owner_share' => number_format($owner / 100, 2, '.', ''),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vehicle_id');
            $table->dropColumn(['category', 'borne_by']);
        });

        Schema::table('remittances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('receipt_id');
            $table->dropConstrainedForeignId('driver_id');
            $table->dropConstrainedForeignId('vehicle_id');
        });

        Schema::table('receipts', function (Blueprint $table) {
            $table->dropUnique(['driver_id', 'vehicle_id', 'received_on']);
            $table->dropConstrainedForeignId('driver_id');
            $table->dropConstrainedForeignId('vehicle_id');
            $table->dropColumn(['driver_share', 'owner_share']);
        });
    }
};
