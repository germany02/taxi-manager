<?php

namespace App\Services;

use App\Models\User;

class StaffAccess
{
    /**
     * @return array{code: string, password: string, must_change_password: bool, access_code_fingerprint: string}
     */
    public static function issue(): array
    {
        $code = AccessCode::generate();

        return [
            'code' => $code,
            'password' => $code,
            'must_change_password' => true,
            'access_code_fingerprint' => AccessCode::fingerprint($code),
        ];
    }

    public static function reset(User $user): string
    {
        $issued = self::issue();

        $user->update([
            'password' => $issued['password'],
            'must_change_password' => true,
            'access_code_fingerprint' => $issued['access_code_fingerprint'],
            'is_active' => true,
        ]);

        return $issued['code'];
    }
}
