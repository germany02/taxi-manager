<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOwner;
use App\Services\RemittanceLedger;
use App\Services\RevenueSplit;
use Database\Factories\ReceiptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $owner_id
 * @property int|null $driver_id
 * @property int|null $vehicle_id
 * @property string $amount
 * @property string $driver_share
 * @property string $owner_share
 * @property Carbon $received_on
 * @property string|null $label
 * @property string|null $remitted_amount
 * @property string|null $collected_amount
 */
#[Fillable([
    'owner_id',
    'driver_id',
    'vehicle_id',
    'amount',
    'driver_share',
    'owner_share',
    'received_on',
    'label',
])]
class Receipt extends Model
{
    /** @use HasFactory<ReceiptFactory> */
    use BelongsToOwner, HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Receipt $receipt): void {
            $ownerId = $receipt->owner_id;

            if ($ownerId === null && is_numeric($receipt->driver_id)) {
                $relatedOwner = Driver::withoutGlobalScopes()->whereKey($receipt->driver_id)->value('owner_id');
                $ownerId = is_numeric($relatedOwner) ? (int) $relatedOwner : null;
            }

            $split = RevenueSplit::of($receipt->amount, RevenueSplit::driverPercent($ownerId));
            $receipt->driver_share = $split['driver'];
            $receipt->owner_share = $split['owner'];
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'driver_share' => 'decimal:2',
            'owner_share' => 'decimal:2',
            'received_on' => 'date',
        ];
    }

    public function remainingToRemit(): string
    {
        if ($this->driver_id === null || $this->vehicle_id === null) {
            return '0.00';
        }

        return RemittanceLedger::remainingOn(
            $this->driver_id,
            $this->vehicle_id,
            $this->received_on->toDateString(),
        );
    }

    public function dailyDue(): string
    {
        return $this->owner_share;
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

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<Remittance, $this>
     */
    public function remittances(): HasMany
    {
        return $this->hasMany(Remittance::class);
    }
}
