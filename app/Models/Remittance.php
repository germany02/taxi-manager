<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOwner;
use Database\Factories\RemittanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $owner_id
 * @property int|null $receipt_id
 * @property int|null $driver_id
 * @property int|null $vehicle_id
 * @property string $amount
 * @property Carbon $remitted_on
 * @property string|null $label
 */
#[Fillable([
    'owner_id',
    'receipt_id',
    'driver_id',
    'vehicle_id',
    'amount',
    'remitted_on',
    'label',
])]
class Remittance extends Model
{
    /** @use HasFactory<RemittanceFactory> */
    use BelongsToOwner, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'remitted_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Receipt, $this>
     */
    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class);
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
}
