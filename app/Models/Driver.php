<?php

namespace App\Models;

use App\Enums\DriverStatus;
use App\Models\Concerns\BelongsToOwner;
use Database\Factories\DriverFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $owner_id
 * @property string $first_name
 * @property string $last_name
 * @property string $phone
 * @property string|null $email
 * @property string $address
 * @property string $city
 * @property string|null $license_number
 * @property string $license_category
 * @property Carbon|null $license_issued_on
 * @property Carbon|null $license_expires_on
 * @property DriverStatus $status
 */
#[Fillable([
    'owner_id',
    'first_name',
    'last_name',
    'phone',
    'email',
    'address',
    'city',
    'license_number',
    'license_category',
    'license_issued_on',
    'license_expires_on',
    'status',
])]
class Driver extends Model
{
    /** @use HasFactory<DriverFactory> */
    use BelongsToOwner, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DriverStatus::class,
            'license_issued_on' => 'date',
            'license_expires_on' => 'date',
        ];
    }

    public function fullName(): string
    {
        return $this->last_name.' '.$this->first_name;
    }

    public function licenseExpired(): bool
    {
        return $this->license_expires_on !== null && $this->license_expires_on->lt(today());
    }

    /**
     * @return HasMany<Assignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    /**
     * @return HasMany<DriverBonus, $this>
     */
    public function bonuses(): HasMany
    {
        return $this->hasMany(DriverBonus::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return HasOne<User, $this>
     */
    public function account(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /**
     * @return HasMany<Trip, $this>
     */
    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }
}
