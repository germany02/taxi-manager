<?php

namespace App\Services;

use App\Enums\DriverStatus;
use App\Enums\VehicleStatus;
use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Vehicle;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class AssignmentGuard
{
    public static function message(int $driverId, int $vehicleId, string $startedOn, ?string $endedOn, ?int $ignoreId = null): ?string
    {
        $driver = Driver::query()->find($driverId);
        $vehicle = Vehicle::query()->find($vehicleId);

        if (! $driver instanceof Driver || ! $vehicle instanceof Vehicle) {
            return null;
        }

        if (! self::isEntirelyPast($endedOn)) {
            if ($vehicle->status === VehicleStatus::Broken) {
                return 'Ce véhicule est en panne. Il ne peut pas être affecté sur une période en cours ou à venir.';
            }

            if ($vehicle->status === VehicleStatus::Maintenance) {
                return 'Ce véhicule est en maintenance. Il ne peut pas être affecté sur une période en cours ou à venir.';
            }

            if ($driver->status === DriverStatus::Suspended) {
                return 'Ce chauffeur est suspendu. Il ne peut pas recevoir d\'affectation sur une période en cours ou à venir.';
            }

            if ($driver->status === DriverStatus::Unavailable) {
                return 'Ce chauffeur est indisponible. Il ne peut pas recevoir d\'affectation sur une période en cours ou à venir.';
            }
        }

        $vehicleConflict = self::overlapping('vehicle_id', $vehicleId, $startedOn, $endedOn, $ignoreId);

        if ($vehicleConflict instanceof Assignment) {
            return 'Ce véhicule est déjà affecté à '.$vehicleConflict->driver->fullName().', '.self::period($vehicleConflict).'.';
        }

        $driverConflict = self::overlapping('driver_id', $driverId, $startedOn, $endedOn, $ignoreId);

        if ($driverConflict instanceof Assignment) {
            return 'Ce chauffeur a déjà une affectation sur '.$driverConflict->vehicle->name().' ('.$driverConflict->vehicle->plate.'), '.self::period($driverConflict).'.';
        }

        return null;
    }

    public static function releaseExpired(): void
    {
        $today = today()->toDateString();

        Vehicle::query()
            ->where('status', VehicleStatus::Assigned)
            ->whereDoesntHave('assignments', function (Builder $query) use ($today): void {
                $query->where('started_on', '<=', $today)
                    ->where(function (Builder $query) use ($today): void {
                        $query->whereNull('ended_on')->orWhere('ended_on', '>=', $today);
                    });
            })
            ->update(['status' => VehicleStatus::Available]);
    }

    public static function syncVehicle(Vehicle $vehicle): void
    {
        $today = today()->toDateString();

        $coversToday = $vehicle->assignments()
            ->where('started_on', '<=', $today)
            ->where(function (Builder $query) use ($today): void {
                $query->whereNull('ended_on')->orWhere('ended_on', '>=', $today);
            })
            ->exists();

        if ($coversToday && $vehicle->status === VehicleStatus::Available) {
            $vehicle->update(['status' => VehicleStatus::Assigned]);
        }

        if (! $coversToday && $vehicle->status === VehicleStatus::Assigned) {
            $vehicle->update(['status' => VehicleStatus::Available]);
        }
    }

    private static function isEntirelyPast(?string $endedOn): bool
    {
        return $endedOn !== null && $endedOn < today()->toDateString();
    }

    private static function overlapping(string $column, int $id, string $startedOn, ?string $endedOn, ?int $ignoreId): ?Assignment
    {
        return Assignment::query()
            ->with(['driver', 'vehicle'])
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->where($column, $id)
            ->where(function (Builder $query) use ($startedOn): void {
                $query->whereNull('ended_on')->orWhere('ended_on', '>=', $startedOn);
            })
            ->when($endedOn !== null, fn (Builder $query) => $query->where('started_on', '<=', $endedOn))
            ->first();
    }

    private static function period(Assignment $assignment): string
    {
        $start = self::label($assignment->started_on);

        if ($assignment->ended_on === null) {
            return 'en cours depuis le '.$start;
        }

        return 'du '.$start.' au '.self::label($assignment->ended_on);
    }

    private static function label(CarbonInterface|string $date): string
    {
        $localized = Carbon::parse($date)->locale('fr');

        if (is_string($localized)) {
            return Carbon::parse($date)->isoFormat('D MMM YYYY');
        }

        return $localized->isoFormat('D MMM YYYY');
    }
}
