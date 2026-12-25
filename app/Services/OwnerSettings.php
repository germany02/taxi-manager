<?php

namespace App\Services;

use App\Models\OwnerSetting;

class OwnerSettings
{
    public const DEFAULT_DRIVER_SHARE = 25;

    public const DEFAULT_ALERT_DAYS = 30;

    public static function current(): OwnerSetting
    {
        return self::for(AccessScope::ownerId());
    }

    public static function for(?int $ownerId): OwnerSetting
    {
        if ($ownerId === null) {
            return self::defaults(null);
        }

        $setting = OwnerSetting::withoutGlobalScopes()->where('owner_id', $ownerId)->first();

        return $setting ?? self::defaults($ownerId);
    }

    /**
     * @param  array{driver_share_percent: int, insurance_alert_days: int, inspection_alert_days: int, license_alert_days: int, alert_email_enabled?: bool, alert_platform_enabled?: bool}  $values
     */
    public static function saveFor(int $ownerId, array $values): OwnerSetting
    {
        return OwnerSetting::withoutGlobalScopes()->updateOrCreate(
            ['owner_id' => $ownerId],
            $values,
        );
    }

    private static function defaults(?int $ownerId): OwnerSetting
    {
        $setting = new OwnerSetting([
            'driver_share_percent' => self::DEFAULT_DRIVER_SHARE,
            'insurance_alert_days' => self::DEFAULT_ALERT_DAYS,
            'inspection_alert_days' => self::DEFAULT_ALERT_DAYS,
            'license_alert_days' => self::DEFAULT_ALERT_DAYS,
            'alert_email_enabled' => true,
            'alert_platform_enabled' => true,
        ]);

        if ($ownerId !== null) {
            $setting->owner_id = $ownerId;
        }

        return $setting;
    }
}
