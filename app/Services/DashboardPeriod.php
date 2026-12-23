<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class DashboardPeriod
{
    /**
     * @return array{from: CarbonInterface, to: CarbonInterface, label: string}
     */
    public static function resolve(string $period, string $from, string $to): array
    {
        $today = CarbonImmutable::now();

        [$start, $end] = match ($period) {
            'today' => [$today->startOfDay(), $today->endOfDay()],
            'week' => [$today->startOfWeek(), $today->endOfWeek()],
            'quarter' => [$today->startOfQuarter(), $today->endOfQuarter()],
            'year' => [$today->startOfYear(), $today->endOfYear()],
            'todate' => [($origin = CarbonImmutable::create(2000, 1, 1)) instanceof CarbonImmutable ? $origin->startOfDay() : $today->startOfYear(), $today->endOfDay()],
            'custom' => self::custom($from, $to),
            default => [$today->startOfMonth(), $today->endOfMonth()],
        };

        $label = $period === 'todate'
            ? 'Jusqu’au '.$end->locale('fr')->isoFormat('D MMMM YYYY')
            : 'Du '.$start->locale('fr')->isoFormat('D MMMM YYYY').' au '.$end->locale('fr')->isoFormat('D MMMM YYYY');

        return [
            'from' => $start,
            'to' => $end,
            'label' => $label,
        ];
    }

    /**
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    private static function custom(string $from, string $to): array
    {
        if ($from === '' || $to === '' || $from > $to) {
            throw new InvalidArgumentException('La période personnalisée est invalide.');
        }

        return [
            CarbonImmutable::parse($from)->startOfDay(),
            CarbonImmutable::parse($to)->endOfDay(),
        ];
    }
}
