<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Receipt;
use App\Models\Remittance;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class RemittanceLedger
{
    public static function assignmentOn(int $driverId, int $vehicleId, string $date): ?Assignment
    {
        return Assignment::query()
            ->where('driver_id', $driverId)
            ->where('vehicle_id', $vehicleId)
            ->whereDate('started_on', '<=', $date)
            ->where(fn ($query) => $query->whereNull('ended_on')->orWhereDate('ended_on', '>=', $date))
            ->orderByDesc('started_on')
            ->first();
    }

    public static function assignmentForDriver(int $driverId, string $date): ?Assignment
    {
        return Assignment::query()
            ->with('vehicle')
            ->where('driver_id', $driverId)
            ->whereDate('started_on', '<=', $date)
            ->where(fn ($query) => $query->whereNull('ended_on')->orWhereDate('ended_on', '>=', $date))
            ->orderByDesc('started_on')
            ->first();
    }

    public static function currentAssignment(int $driverId, int $vehicleId): ?Assignment
    {
        return self::assignmentOn($driverId, $vehicleId, today()->toDateString());
    }

    public static function receiptOn(int $driverId, int $vehicleId, string $date): ?Receipt
    {
        return Receipt::query()
            ->where('driver_id', $driverId)
            ->where('vehicle_id', $vehicleId)
            ->whereDate('received_on', $date)
            ->first();
    }

    public static function paidOn(int $driverId, int $vehicleId, string $date): string
    {
        $cents = 0;

        foreach (self::remittancesOn($driverId, $vehicleId, $date) as $remittance) {
            $cents += RevenueSplit::cents($remittance->amount);
        }

        return RevenueSplit::fromCents($cents);
    }

    public static function dueOn(int $driverId, int $vehicleId, string $date): string
    {
        if ($date > today()->toDateString()) {
            return '0.00';
        }

        $receipt = self::receiptOn($driverId, $vehicleId, $date);

        return $receipt instanceof Receipt ? $receipt->owner_share : '0.00';
    }

    public static function remainingOn(int $driverId, int $vehicleId, string $date): string
    {
        return RevenueSplit::fromCents(max(
            0,
            RevenueSplit::cents(self::dueOn($driverId, $vehicleId, $date)) - RevenueSplit::cents(self::paidOn($driverId, $vehicleId, $date)),
        ));
    }

    public static function pending(string $start, string $end, ?int $driverId = null, ?int $vehicleId = null): string
    {
        $cents = 0;

        foreach (self::days($start, $end, $driverId, $vehicleId) as $day) {
            $cents += RevenueSplit::cents($day['remaining']);
        }

        return RevenueSplit::fromCents($cents);
    }

    /**
     * @return list<array{
     *     date: string,
     *     label: string,
     *     weekday: string,
     *     sunday: bool,
     *     future: bool,
     *     driver_id: int,
     *     vehicle_id: int,
     *     driver: string,
     *     vehicle: string,
     *     plate: string,
     *     receipt: string,
     *     due: string,
     *     paid: string,
     *     remaining: string,
     *     gap: string
     * }>
     */
    public static function days(string $start, string $end, ?int $driverId = null, ?int $vehicleId = null): array
    {
        $from = CarbonImmutable::parse($start)->startOfDay();
        $to = CarbonImmutable::parse($end)->startOfDay();
        $assignments = Assignment::query()
            ->with(['driver', 'vehicle'])
            ->whereDate('started_on', '<=', $to->toDateString())
            ->where(fn ($query) => $query->whereNull('ended_on')->orWhereDate('ended_on', '>=', $from->toDateString()))
            ->when($driverId !== null, fn ($query) => $query->where('driver_id', $driverId))
            ->when($vehicleId !== null, fn ($query) => $query->where('vehicle_id', $vehicleId))
            ->orderBy('driver_id')
            ->get();

        $receipts = Receipt::query()
            ->with(['driver', 'vehicle'])
            ->whereDate('received_on', '>=', $from->toDateString())
            ->whereDate('received_on', '<=', $to->toDateString())
            ->when($driverId !== null, fn ($query) => $query->where('driver_id', $driverId))
            ->when($vehicleId !== null, fn ($query) => $query->where('vehicle_id', $vehicleId))
            ->get();

        $rows = [];
        $seen = [];

        for ($day = $from; $day->lessThanOrEqualTo($to); $day = $day->addDay()) {
            $date = $day->toDateString();

            foreach ($assignments as $assignment) {
                if (! self::covers($assignment, $date) || $assignment->driver === null || $assignment->vehicle === null) {
                    continue;
                }

                $key = $date.'-'.$assignment->driver_id.'-'.$assignment->vehicle_id;
                $seen[$key] = true;
                $rows[] = self::row($day, $assignment->driver_id, $assignment->vehicle_id, $assignment->driver->fullName(), $assignment->vehicle->name(), $assignment->vehicle->plate);
            }

            foreach ($receipts as $receipt) {
                if ($receipt->received_on->toDateString() !== $date || $receipt->driver === null || $receipt->vehicle === null) {
                    continue;
                }

                $key = $date.'-'.$receipt->driver_id.'-'.$receipt->vehicle_id;

                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;
                $rows[] = self::row($day, (int) $receipt->driver_id, (int) $receipt->vehicle_id, $receipt->driver->fullName(), $receipt->vehicle->name(), $receipt->vehicle->plate);
            }
        }

        return $rows;
    }

    /**
     * @return array{
     *     date: string,
     *     label: string,
     *     weekday: string,
     *     sunday: bool,
     *     future: bool,
     *     driver_id: int,
     *     vehicle_id: int,
     *     driver: string,
     *     vehicle: string,
     *     plate: string,
     *     receipt: string,
     *     due: string,
     *     paid: string,
     *     remaining: string,
     *     gap: string
     * }
     */
    private static function row(CarbonImmutable $day, int $driverId, int $vehicleId, string $driver, string $vehicle, string $plate): array
    {
        $date = $day->toDateString();
        $receipt = self::receiptOn($driverId, $vehicleId, $date);
        $due = self::dueOn($driverId, $vehicleId, $date);
        $paid = self::paidOn($driverId, $vehicleId, $date);
        $localized = $day->locale('fr');

        return [
            'date' => $date,
            'label' => $day->format('d/m/Y'),
            'weekday' => $localized instanceof CarbonInterface ? ucfirst($localized->isoFormat('dddd')) : $day->format('l'),
            'sunday' => $day->isSunday(),
            'future' => $date > today()->toDateString(),
            'driver_id' => $driverId,
            'vehicle_id' => $vehicleId,
            'driver' => $driver,
            'vehicle' => $vehicle,
            'plate' => $plate,
            'receipt' => $receipt instanceof Receipt ? $receipt->amount : '0.00',
            'due' => $due,
            'paid' => $paid,
            'remaining' => self::remainingOn($driverId, $vehicleId, $date),
            'gap' => RevenueSplit::fromCents(RevenueSplit::cents($paid) - RevenueSplit::cents($due)),
        ];
    }

    /**
     * @return Collection<int, Remittance>
     */
    private static function remittancesOn(int $driverId, int $vehicleId, string $date): Collection
    {
        return Remittance::query()
            ->where('driver_id', $driverId)
            ->where('vehicle_id', $vehicleId)
            ->whereDate('remitted_on', $date)
            ->get();
    }

    private static function covers(Assignment $assignment, string $date): bool
    {
        $started = $assignment->started_on->toDateString();
        $ended = $assignment->ended_on?->toDateString();

        return $started <= $date && ($ended === null || $ended >= $date);
    }
}
