<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Driver;
use App\Models\Role;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class DriverAccess
{
    public static function activate(Driver $driver): string
    {
        self::ensureEmail($driver);

        $account = self::account($driver);

        if ($account instanceof User && $account->is_active) {
            throw ValidationException::withMessages([
                'access' => 'Ce chauffeur a déjà un accès actif.',
            ]);
        }

        $code = AccessCode::generate();

        if ($account instanceof User) {
            $account->update([
                'name' => $driver->fullName(),
                'email' => $driver->email,
                'owner_id' => $driver->owner_id,
                'password' => $code,
                'must_change_password' => true,
                'access_code_fingerprint' => AccessCode::fingerprint($code),
                'is_active' => true,
            ]);

            return $code;
        }

        User::query()->create([
            'name' => $driver->fullName(),
            'email' => $driver->email,
            'role' => UserRole::Driver,
            'role_id' => Role::query()->where('slug', UserRole::Driver->value)->value('id'),
            'driver_id' => $driver->id,
            'owner_id' => $driver->owner_id,
            'password' => $code,
            'must_change_password' => true,
            'access_code_fingerprint' => AccessCode::fingerprint($code),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        return $code;
    }

    public static function reset(Driver $driver): string
    {
        $account = self::requireAccount($driver);
        $code = AccessCode::generate();

        $account->update([
            'password' => $code,
            'must_change_password' => true,
            'access_code_fingerprint' => AccessCode::fingerprint($code),
            'is_active' => true,
        ]);

        return $code;
    }

    public static function revoke(Driver $driver): void
    {
        self::requireAccount($driver)->update(['is_active' => false]);
    }

    public static function reactivate(Driver $driver): void
    {
        $account = self::requireAccount($driver);

        if ($account->is_active) {
            throw ValidationException::withMessages([
                'access' => 'Cet accès est déjà actif.',
            ]);
        }

        $account->update(['is_active' => true]);
    }

    public static function account(Driver $driver): ?User
    {
        return User::query()->where('driver_id', $driver->id)->first();
    }

    public static function status(Driver $driver): string
    {
        $account = self::account($driver);

        if (! $account instanceof User) {
            return 'Aucun accès';
        }

        return $account->is_active ? 'Accès actif' : 'Accès désactivé';
    }

    private static function requireAccount(Driver $driver): User
    {
        $account = self::account($driver);

        if (! $account instanceof User) {
            throw ValidationException::withMessages([
                'access' => 'Ce chauffeur n\'a pas encore d\'accès.',
            ]);
        }

        return $account;
    }

    private static function ensureEmail(Driver $driver): void
    {
        if (! is_string($driver->email) || $driver->email === '') {
            throw ValidationException::withMessages([
                'access' => 'Renseignez l\'adresse e-mail du chauffeur avant d\'activer son accès.',
            ]);
        }

        $taken = User::query()
            ->where('email', $driver->email)
            ->where(function ($query) use ($driver): void {
                $query->whereNull('driver_id')->orWhere('driver_id', '!=', $driver->id);
            })
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'access' => 'Cette adresse e-mail est déjà utilisée par un autre compte.',
            ]);
        }
    }
}
