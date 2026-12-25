<?php

namespace App\Services;

final class RevenueSplit
{
    /**
     * @return array{driver: string, owner: string}
     */
    public static function of(string|float|int $amount, ?int $driverPercent = null): array
    {
        $percent = max(0, min(100, $driverPercent ?? self::driverPercent()));
        $cents = self::cents($amount);
        $driver = intdiv($cents * $percent, 100);

        return [
            'driver' => self::fromCents($driver),
            'owner' => self::fromCents($cents - $driver),
        ];
    }

    public static function driverPercent(?int $ownerId = null): int
    {
        return OwnerSettings::for($ownerId ?? AccessScope::ownerId())->driver_share_percent;
    }

    public static function ownerPercent(?int $ownerId = null): int
    {
        return 100 - self::driverPercent($ownerId);
    }

    public static function cents(string|float|int|null $amount): int
    {
        $normalized = number_format((float) $amount, 2, '.', '');
        $parts = explode('.', $normalized);

        return ((int) $parts[0]) * 100 + (int) $parts[1];
    }

    public static function fromCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $cents = abs($cents);

        return $sign.intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function money(string|float|int|null $amount): string
    {
        $cents = self::cents($amount);
        $formatted = number_format(intdiv(abs($cents), 100), 0, ',', ' ');
        $fraction = abs($cents) % 100;

        if ($fraction !== 0) {
            $formatted .= ','.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT);
        }

        return ($cents < 0 ? '-' : '').$formatted.' FCFA';
    }
}
