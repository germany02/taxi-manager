<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $owner_id
 * @property int $driver_id
 * @property int $vehicle_id
 * @property Carbon $started_on
 * @property Carbon|null $ended_on
 * @property string|null $daily_amount
 */
#[Fillable(['owner_id', 'driver_id', 'vehicle_id', 'started_on', 'ended_on', 'daily_amount'])]
class Assignment extends Model
{
    use BelongsToOwner;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_on' => 'date',
            'ended_on' => 'date',
            'daily_amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Driver, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function isCurrent(): bool
    {
        return $this->ended_on === null;
    }

    public function situation(): string
    {
        if ($this->started_on->gt(today())) {
            return 'À venir';
        }

        if ($this->ended_on === null || $this->ended_on->gte(today())) {
            return 'En cours';
        }

        return 'Terminée';
    }
}
