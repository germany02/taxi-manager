<?php

namespace Database\Seeders;

use App\Enums\DriverStatus;
use App\Enums\ExpenseBearer;
use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Enums\VehicleStatus;
use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\Remittance;
use App\Models\Trip;
use App\Models\Vehicle;
use App\Services\RevenueSplit;
use Illuminate\Database\Seeder;

class OperationsSeeder extends Seeder
{
    public function run(): void
    {
        Assignment::query()->delete();
        Trip::query()->delete();
        Payment::query()->delete();
        Remittance::query()->delete();
        Expense::query()->delete();
        Receipt::query()->delete();
        Driver::query()->delete();
        Vehicle::query()->delete();

        $drivers = [
            ['Mambouka', 'Jean-Pierre', DriverStatus::Active, '06 123 45 67', '12 avenue de l\'Indépendance', 'Brazzaville', 'CG-PERM-00125'],
            ['Okombi', 'Alain', DriverStatus::Active, '05 987 65 43', '8 rue des Martyrs', 'Poto-Poto', 'CG-PERM-00126'],
            ['Koumba', 'Grâce', DriverStatus::Active, '06 111 22 33', '21 boulevard Lumumba', 'Makélékélé', 'CG-PERM-00127'],
            ['Mouanga', 'Didier', DriverStatus::Unavailable, '05 444 55 66', '4 rue Mbamba', 'Ouenzé', 'CG-PERM-00128'],
            ['Bokoua', 'Serge', DriverStatus::Active, '06 777 88 99', '15 avenue de la Paix', 'Talangaï', 'CG-PERM-00129'],
            ['Tsoumbou', 'Evens', DriverStatus::Suspended, '05 222 33 44', '3 cité Mfilou', 'Mfilou', 'CG-PERM-00130'],
            ['Kibangou', 'Mireille', DriverStatus::Active, '06 666 77 88', '9 rue Bacongo', 'Bacongo', 'CG-PERM-00131'],
            ['Lissoumba', 'Patrick', DriverStatus::Active, '05 555 66 77', '18 avenue Diata', 'Diata', 'CG-PERM-00132'],
        ];

        foreach ($drivers as [$lastName, $firstName, $status, $phone, $address, $city, $license]) {
            Driver::query()->create([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'status' => $status,
                'phone' => $phone,
                'email' => strtolower($firstName).'.'.strtolower($lastName).'@example.cg',
                'address' => $address,
                'city' => $city,
                'license_number' => $license,
                'license_category' => 'B',
                'license_issued_on' => now()->subYears(4)->toDateString(),
                'license_expires_on' => now()->addYear()->toDateString(),
            ]);
        }

        $vehicles = [
            ['BZ-1842-AA', 'Toyota', 'Corolla', 2019, VehicleStatus::Assigned],
            ['BZ-2201-BB', 'Hyundai', 'Accent', 2018, VehicleStatus::Assigned],
            ['BZ-3094-CC', 'Peugeot', '208', 2020, VehicleStatus::Assigned],
            ['BZ-4410-DD', 'Renault', 'Clio', 2017, VehicleStatus::Assigned],
            ['BZ-1188-EE', 'Toyota', 'Yaris', 2021, VehicleStatus::Available],
            ['BZ-5520-FF', 'Suzuki', 'Alto', 2016, VehicleStatus::Available],
            ['BZ-6702-GG', 'Toyota', 'Vitz', 2015, VehicleStatus::Available],
            ['BZ-7815-HH', 'Hyundai', 'i10', 2014, VehicleStatus::Broken],
            ['BZ-2040-KL', 'Kia', 'Picanto', 2018, VehicleStatus::Maintenance],
            ['BZ-9155-MN', 'Peugeot', '301', 2019, VehicleStatus::Maintenance],
        ];

        foreach ($vehicles as [$plate, $brand, $model, $year, $status]) {
            Vehicle::query()->create([
                'plate' => $plate,
                'brand' => $brand,
                'model' => $model,
                'year' => $year,
                'status' => $status,
                'insurance_expires_on' => $plate === 'BZ-2040-KL'
                    ? now()->subMonth()->toDateString()
                    : now()->addYear()->toDateString(),
                'inspection_expires_on' => $plate === 'BZ-7815-HH'
                    ? now()->subMonth()->toDateString()
                    : now()->addMonths(6)->toDateString(),
            ]);
        }

        $today = now()->toDateString();
        $earlierThisMonth = now()->day > 1 ? now()->startOfMonth()->toDateString() : $today;
        $lastMonth = now()->subMonthNoOverflow()->toDateString();

        $mambouka = Driver::query()->where('last_name', 'Mambouka')->firstOrFail();
        $corolla = Vehicle::query()->where('plate', 'BZ-1842-AA')->firstOrFail();
        $accent = Vehicle::query()->where('plate', 'BZ-2201-BB')->firstOrFail();

        Assignment::query()->create([
            'driver_id' => $mambouka->id,
            'vehicle_id' => $accent->id,
            'started_on' => now()->subMonths(4)->toDateString(),
            'ended_on' => now()->subMonths(2)->toDateString(),
            'daily_amount' => 17000,
        ]);

        Assignment::query()->create([
            'driver_id' => $mambouka->id,
            'vehicle_id' => $corolla->id,
            'started_on' => now()->subMonths(2)->toDateString(),
            'ended_on' => null,
            'daily_amount' => 17000,
        ]);

        $okombi = Driver::query()->where('last_name', 'Okombi')->firstOrFail();
        $koumba = Driver::query()->where('last_name', 'Koumba')->firstOrFail();
        $bokoua = Driver::query()->where('last_name', 'Bokoua')->firstOrFail();

        Assignment::query()->create([
            'driver_id' => $okombi->id,
            'vehicle_id' => $accent->id,
            'started_on' => now()->subMonth()->toDateString(),
            'ended_on' => null,
            'daily_amount' => 15000,
        ]);

        Assignment::query()->create([
            'driver_id' => $koumba->id,
            'vehicle_id' => Vehicle::query()->where('plate', 'BZ-3094-CC')->firstOrFail()->id,
            'started_on' => now()->subMonths(3)->toDateString(),
            'ended_on' => null,
            'daily_amount' => 17000,
        ]);

        Assignment::query()->create([
            'driver_id' => $bokoua->id,
            'vehicle_id' => Vehicle::query()->where('plate', 'BZ-4410-DD')->firstOrFail()->id,
            'started_on' => now()->subWeeks(2)->toDateString(),
            'ended_on' => null,
            'daily_amount' => 15000,
        ]);

        foreach (range(1, 4) as $ignored) {
            Trip::query()->create([
                'occurred_on' => $today,
                'driver_id' => $mambouka->id,
                'vehicle_id' => $corolla->id,
            ]);
        }

        foreach (range(1, 11) as $ignored) {
            Trip::query()->create(['occurred_on' => $earlierThisMonth]);
        }

        foreach (range(1, 9) as $ignored) {
            Trip::query()->create(['occurred_on' => $lastMonth]);
        }

        $peugeot208 = Vehicle::query()->where('plate', 'BZ-3094-CC')->firstOrFail();
        $picanto = Vehicle::query()->where('plate', 'BZ-2040-KL')->firstOrFail();
        $peugeot301 = Vehicle::query()->where('plate', 'BZ-9155-MN')->firstOrFail();

        $todayReceipt = $this->receipt($mambouka->id, $corolla->id, 180_000, $today, 'Recettes du jour');
        $monthReceipt = $this->receipt($okombi->id, $accent->id, 1_070_000, $earlierThisMonth, 'Recettes du mois');
        $previousReceipt = $this->receipt($koumba->id, $peugeot208->id, 980_000, $lastMonth, 'Recettes du mois précédent');

        foreach ([$todayReceipt, $monthReceipt, $previousReceipt] as $receipt) {
            $receipt->payments()->create([
                'method' => PaymentMethod::Cash,
                'amount' => $receipt->amount,
                'paid_on' => $receipt->received_on,
            ]);
        }

        Remittance::query()->create([
            'receipt_id' => $todayReceipt->id,
            'driver_id' => $mambouka->id,
            'vehicle_id' => $corolla->id,
            'amount' => 90_000,
            'remitted_on' => $today,
            'label' => 'Versements du jour',
        ]);
        Remittance::query()->create([
            'receipt_id' => $monthReceipt->id,
            'driver_id' => $okombi->id,
            'vehicle_id' => $accent->id,
            'amount' => 550_000,
            'remitted_on' => $earlierThisMonth,
            'label' => 'Versements du mois',
        ]);
        Remittance::query()->create([
            'receipt_id' => $previousReceipt->id,
            'driver_id' => $koumba->id,
            'vehicle_id' => $peugeot208->id,
            'amount' => 470_000,
            'remitted_on' => $lastMonth,
            'label' => 'Versements du mois précédent',
        ]);

        Expense::query()->create([
            'vehicle_id' => $corolla->id,
            'amount' => 35_000,
            'category' => ExpenseCategory::Fuel,
            'borne_by' => ExpenseBearer::Owner,
            'spent_on' => $today,
            'label' => 'Carburant',
        ]);
        Expense::query()->create([
            'vehicle_id' => $picanto->id,
            'amount' => 175_000,
            'category' => ExpenseCategory::Maintenance,
            'borne_by' => ExpenseBearer::Owner,
            'spent_on' => $earlierThisMonth,
            'label' => 'Entretien et charges',
        ]);
        Expense::query()->create([
            'vehicle_id' => $peugeot301->id,
            'amount' => 260_000,
            'category' => ExpenseCategory::Other,
            'borne_by' => ExpenseBearer::Owner,
            'spent_on' => $lastMonth,
            'label' => 'Charges du mois précédent',
        ]);
    }

    private function receipt(int $driverId, int $vehicleId, int $amount, string $date, string $label): Receipt
    {
        $split = RevenueSplit::of($amount);

        return Receipt::query()->create([
            'driver_id' => $driverId,
            'vehicle_id' => $vehicleId,
            'amount' => $amount,
            'driver_share' => $split['driver'],
            'owner_share' => $split['owner'],
            'received_on' => $date,
            'label' => $label,
        ]);
    }
}
