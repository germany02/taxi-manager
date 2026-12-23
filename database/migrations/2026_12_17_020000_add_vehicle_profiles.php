<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('brand')->default('');
            $table->string('model')->default('');
            $table->unsignedSmallInteger('year')->default(2018);
            $table->date('insurance_expires_on')->nullable();
            $table->date('inspection_expires_on')->nullable();
        });

        foreach (DB::table('vehicles')->get() as $vehicle) {
            $parts = explode(' ', (string) $vehicle->label, 2);

            DB::table('vehicles')->where('id', $vehicle->id)->update([
                'brand' => $parts[0],
                'model' => $parts[1] ?? '',
                'year' => 2018,
                'insurance_expires_on' => now()->addYear()->toDateString(),
                'inspection_expires_on' => now()->addMonths(6)->toDateString(),
            ]);
        }

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn('label');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('label')->default('');
        });

        foreach (DB::table('vehicles')->get() as $vehicle) {
            DB::table('vehicles')->where('id', $vehicle->id)->update([
                'label' => trim($vehicle->brand.' '.$vehicle->model),
            ]);
        }

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn([
                'brand',
                'model',
                'year',
                'insurance_expires_on',
                'inspection_expires_on',
            ]);
        });
    }
};
