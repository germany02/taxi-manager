<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Driver;
use App\Models\Receipt;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class AccessScope
{
    public static function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    public static function seesAll(): bool
    {
        $user = self::user();

        return $user === null || $user->isAdmin();
    }

    public static function ownerId(): ?int
    {
        $user = self::user();

        if ($user === null || $user->isAdmin()) {
            return null;
        }

        return $user->owner_id;
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     */
    public static function constrain(Builder $query, string $modelClass): void
    {
        if (self::seesAll()) {
            return;
        }

        $user = self::user();
        $ownerId = self::ownerId();
        $table = $query->getModel()->getTable();

        if ($user === null || $ownerId === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where($table.'.owner_id', $ownerId);

        if (! $user->isDriver() || $user->driver_id === null) {
            return;
        }

        match ($modelClass) {
            Driver::class => $query->where($table.'.id', $user->driver_id),
            Vehicle::class => $query->where(function (Builder $vehicles) use ($user): void {
                $vehicles->whereHas('assignments', fn (Builder $assignments) => $assignments->where('driver_id', $user->driver_id))
                    ->orWhereHas('trips', fn (Builder $trips) => $trips->where('driver_id', $user->driver_id))
                    ->orWhereHas('receipts', fn (Builder $receipts) => $receipts->where('driver_id', $user->driver_id));
            }),
            default => self::constrainDriverRows($query, $table, $user->driver_id),
        };
    }

    public static function ownerIdForNewRecord(Model $model): ?int
    {
        $explicit = $model->getAttribute('owner_id');

        if (is_numeric($explicit)) {
            return (int) $explicit;
        }

        $user = self::user();

        if ($user instanceof User && ! $user->isAdmin()) {
            return $user->owner_id;
        }

        foreach (['driver_id', 'vehicle_id', 'receipt_id'] as $foreignKey) {
            $relatedId = $model->getAttribute($foreignKey);

            if (! is_numeric($relatedId)) {
                continue;
            }

            $relatedOwner = match ($foreignKey) {
                'driver_id' => Driver::withoutGlobalScopes()->whereKey($relatedId)->value('owner_id'),
                'vehicle_id' => Vehicle::withoutGlobalScopes()->whereKey($relatedId)->value('owner_id'),
                default => Receipt::withoutGlobalScopes()->whereKey($relatedId)->value('owner_id'),
            };

            if (is_numeric($relatedOwner)) {
                return (int) $relatedOwner;
            }
        }

        return $user?->isAdmin() ? null : $user?->owner_id;
    }

    /**
     * @return Collection<int, User>
     */
    public static function owners(): Collection
    {
        return User::query()
            ->where('role', UserRole::Owner)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     */
    private static function constrainDriverRows(Builder $query, string $table, int $driverId): void
    {
        if (in_array($table, ['receipts', 'remittances', 'assignments', 'trips', 'driver_bonuses'], true)) {
            $query->where($table.'.driver_id', $driverId);
        }

        if ($table === 'expenses') {
            $query->whereRaw('1 = 0');
        }
    }
}
