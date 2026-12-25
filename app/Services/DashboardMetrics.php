<?php

namespace App\Services;

use App\Enums\VehicleStatus;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Receipt;
use App\Models\Remittance;
use App\Models\Trip;
use App\Models\Vehicle;
use Carbon\CarbonInterface;

class DashboardMetrics
{
    /**
     * @param  list<array{tone: string, text: string}>  $alerts
     */
    public function __construct(
        public int $driverCount,
        public int $vehicleCount,
        public int $tripCount,
        public int $availableVehicles,
        public int $assignedVehicles,
        public int $brokenVehicles,
        public int $maintenanceVehicles,
        public float $receipts,
        public float $remittances,
        public float $expenses,
        public array $alerts,
    ) {}

    public static function between(CarbonInterface $from, CarbonInterface $to): self
    {
        AssignmentGuard::releaseExpired();

        $start = $from->startOfDay()->toDateTimeString();
        $end = $to->endOfDay()->toDateTimeString();

        $tripCount = Trip::query()->whereBetween('occurred_on', [$start, $end])->count();
        $receipts = (float) Receipt::query()->whereBetween('received_on', [$start, $end])->sum('amount');
        $remittances = (float) Remittance::query()->whereBetween('remitted_on', [$start, $end])->sum('amount');
        $expenses = (float) Expense::query()->whereBetween('spent_on', [$start, $end])->sum('amount');

        return new self(
            driverCount: Driver::query()->count(),
            vehicleCount: Vehicle::query()->count(),
            tripCount: $tripCount,
            availableVehicles: Vehicle::query()->where('status', VehicleStatus::Available)->count(),
            assignedVehicles: Vehicle::query()->where('status', VehicleStatus::Assigned)->count(),
            brokenVehicles: Vehicle::query()->where('status', VehicleStatus::Broken)->count(),
            maintenanceVehicles: Vehicle::query()->where('status', VehicleStatus::Maintenance)->count(),
            receipts: $receipts,
            remittances: $remittances,
            expenses: $expenses,
            alerts: self::alerts($receipts, $expenses, $tripCount),
        );
    }

    public function balance(): float
    {
        return $this->receipts - $this->expenses;
    }

    public function assignmentRate(): int
    {
        if ($this->vehicleCount === 0) {
            return 0;
        }

        return (int) round(($this->assignedVehicles / $this->vehicleCount) * 100);
    }

    public function remittanceRate(): int
    {
        if ($this->receipts <= 0) {
            return 0;
        }

        return (int) round(($this->remittances / $this->receipts) * 100);
    }

    public static function money(float $amount): string
    {
        return number_format($amount, 0, ',', ' ').' FCFA';
    }

    /**
     * @return list<array{tone: string, text: string}>
     */
    private static function alerts(float $receipts, float $expenses, int $tripCount): array
    {
        $alerts = AlertCenter::dashboardAlerts();

        if ($expenses > $receipts) {
            $alerts[] = [
                'tone' => 'warning',
                'text' => 'Les dépenses dépassent les recettes de '.self::money($expenses - $receipts).' sur cette période.',
            ];
        }

        if ($tripCount === 0) {
            $alerts[] = [
                'tone' => 'info',
                'text' => 'Aucune course enregistrée sur cette période.',
            ];
        }

        return $alerts;
    }
}
