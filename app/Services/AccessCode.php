<?php

namespace App\Services;

use App\Models\User;

class AccessCode
{
    public static function generate(): string
    {
        do {
            $code = self::random();
        } while (User::query()->where('access_code_fingerprint', self::fingerprint($code))->exists());

        return $code;
    }

    public static function fingerprint(string $code): string
    {
        return hash('sha256', strtoupper(trim($code)));
    }

    private static function random(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';

        for ($i = 0; $i < 10; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return substr($code, 0, 4).'-'.substr($code, 4, 4).'-'.substr($code, 8, 2);
    }
}
