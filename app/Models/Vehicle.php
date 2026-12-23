<?php

namespace App\Models;

use App\Enums\VehicleStatus;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $plate
 * @property string $brand
 * @property string $model
 * @property int $year
 * @property Carbon|null $insurance_expires_on
 * @property Carbon|null $inspection_expires_on
 * @property VehicleStatus $status
 */
#[Fillable([
    'plate',
    'brand',
    'model',
    'year',
    'insurance_expires_on',
    'inspection_expires_on',
    'status',
])]
class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'insurance_expires_on' => 'date',
            'inspection_expires_on' => 'date',
            'status' => VehicleStatus::class,
        ];
    }

    public function name(): string
    {
        return trim($this->brand.' '.$this->model);
    }

    public function insuranceExpired(): bool
    {
        return $this->insurance_expires_on !== null && $this->insurance_expires_on->lt(today());
    }

    public function inspectionExpired(): bool
    {
        return $this->inspection_expires_on !== null && $this->inspection_expires_on->lt(today());
    }

    /**
     * @return HasMany<Assignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    /**
     * @return HasMany<Trip, $this>
     */
    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }
}
