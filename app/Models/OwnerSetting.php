<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $owner_id
 * @property int $driver_share_percent
 * @property int $insurance_alert_days
 * @property int $inspection_alert_days
 * @property int $license_alert_days
 * @property bool $alert_email_enabled
 * @property bool $alert_platform_enabled
 */
#[Fillable([
    'owner_id',
    'driver_share_percent',
    'insurance_alert_days',
    'inspection_alert_days',
    'license_alert_days',
    'alert_email_enabled',
    'alert_platform_enabled',
])]
class OwnerSetting extends Model
{
    use BelongsToOwner;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'driver_share_percent' => 'integer',
            'insurance_alert_days' => 'integer',
            'inspection_alert_days' => 'integer',
            'license_alert_days' => 'integer',
            'alert_email_enabled' => 'boolean',
            'alert_platform_enabled' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
