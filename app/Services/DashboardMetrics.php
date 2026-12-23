<?php

namespace App\Services;

use App\Enums\DriverStatus;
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
        $alerts = [];

        $maintenance = Vehicle::query()
            ->where('status', VehicleStatus::Maintenance)
            ->orderBy('plate')
            ->get();

        if ($maintenance->isNotEmpty()) {
            $alerts[] = [
                'tone' => 'warning',
                'text' => self::listAlert(
                    $maintenance->count(),
                    'véhicule est en maintenance',
                    'véhicules sont en maintenance',
                    $maintenance->map(fn (Vehicle $vehicle): string => $vehicle->plate.' ('.$vehicle->name().')')->values()->all(),
                ),
            ];
        }

        $broken = Vehicle::query()
            ->where('status', VehicleStatus::Broken)
            ->orderBy('plate')
            ->get();

        if ($broken->isNotEmpty()) {
            $alerts[] = [
                'tone' => 'warning',
                'text' => self::listAlert(
                    $broken->count(),
                    'véhicule est en panne',
                    'véhicules sont en panne',
                    $broken->map(fn (Vehicle $vehicle): string => $vehicle->plate.' ('.$vehicle->name().')')->values()->all(),
                ),
            ];
        }

        $insurance = Vehicle::query()
            ->whereDate('insurance_expires_on', '<', today())
            ->orderBy('plate')
            ->get();

        if ($insurance->isNotEmpty()) {
            $alerts[] = [
                'tone' => 'warning',
                'text' => self::listAlert(
                    $insurance->count(),
                    'assurance est échue',
                    'assurances sont échues',
                    $insurance->map(fn (Vehicle $vehicle): string => $vehicle->plate.' ('.$vehicle->name().')')->values()->all(),
                ),
            ];
        }

        $inspections = Vehicle::query()
            ->whereDate('inspection_expires_on', '<', today())
            ->orderBy('plate')
            ->get();

        if ($inspections->isNotEmpty()) {
            $alerts[] = [
                'tone' => 'warning',
                'text' => self::listAlert(
                    $inspections->count(),
                    'visite technique est échue',
                    'visites techniques sont échues',
                    $inspections->map(fn (Vehicle $vehicle): string => $vehicle->plate.' ('.$vehicle->name().')')->values()->all(),
                ),
            ];
        }

        $unavailable = Driver::query()->where('status', DriverStatus::Unavailable)->orderBy('last_name')->get();

        if ($unavailable->isNotEmpty()) {
            $alerts[] = [
                'tone' => 'warning',
                'text' => self::listAlert(
                    $unavailable->count(),
                    'chauffeur est indisponible',
                    'chauffeurs sont indisponibles',
                    $unavailable->map(fn (Driver $driver): string => $driver->fullName())->values()->all(),
                ),
            ];
        }

        $suspended = Driver::query()->where('status', DriverStatus::Suspended)->orderBy('last_name')->get();

        if ($suspended->isNotEmpty()) {
            $alerts[] = [
                'tone' => 'warning',
                'text' => self::listAlert(
                    $suspended->count(),
                    'chauffeur est suspendu',
                    'chauffeurs sont suspendus',
                    $suspended->map(fn (Driver $driver): string => $driver->fullName())->values()->all(),
                ),
            ];
        }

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

    /**
     * @param  array<int, string>  $items
     */
    private static function listAlert(int $count, string $singular, string $plural, array $items): string
    {
        $shown = implode(', ', array_slice($items, 0, 3));
        $extra = $count - min($count, 3);

        if ($extra > 0) {
            $shown .= ' et '.$extra.' autre'.($extra > 1 ? 's' : '');
        }

        $lead = $count === 1 ? '1 '.$singular : $count.' '.$plural;

        return $lead.' : '.$shown.'.';
    }
}
