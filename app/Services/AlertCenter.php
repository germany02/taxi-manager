<?php

namespace App\Services;

use App\Enums\DriverStatus;
use App\Enums\VehicleStatus;
use App\Mail\AlertDigestMail;
use App\Models\Driver;
use App\Models\OwnerAlert;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

class AlertCenter
{
    /**
     * @return list<array{tone: string, text: string}>
     */
    public static function dashboardAlerts(): array
    {
        return array_map(
            fn (array $alert): array => [
                'tone' => $alert['tone'],
                'text' => $alert['message'],
            ],
            self::collect(AccessScope::ownerId()),
        );
    }

    public static function syncCurrentUser(): void
    {
        $user = AccessScope::user();

        if (! $user instanceof User || $user->owner_id === null || $user->isDriver()) {
            return;
        }

        self::sync($user->owner_id);
    }

    public static function dispatchFor(User $owner): void
    {
        if ($owner->owner_id === null) {
            return;
        }

        $settings = OwnerSettings::for($owner->owner_id);
        $alerts = self::sync($owner->owner_id);

        if (! $settings->alert_email_enabled || $alerts->isEmpty() || ! filled($owner->email)) {
            return;
        }

        $pending = $alerts->filter(function (OwnerAlert $alert): bool {
            return $alert->emailed_at === null || $alert->emailed_at->lt(today());
        });

        if ($pending->isEmpty()) {
            return;
        }

        Mail::to($owner->email)->send(new AlertDigestMail(
            $owner,
            $pending->map(fn (OwnerAlert $alert): array => [
                'title' => $alert->title,
                'message' => $alert->message,
                'url' => $alert->url,
            ])->values(),
        ));

        OwnerAlert::withoutGlobalScopes()
            ->whereIn('id', $pending->pluck('id'))
            ->update(['emailed_at' => now()]);
    }

    /**
     * @return Collection<int, OwnerAlert>
     */
    public static function sync(int $ownerId): Collection
    {
        $settings = OwnerSettings::for($ownerId);
        $current = self::collect($ownerId);
        $fingerprints = [];

        foreach ($current as $alert) {
            $fingerprints[] = $alert['fingerprint'];

            $existing = OwnerAlert::withoutGlobalScopes()
                ->where('owner_id', $ownerId)
                ->where('fingerprint', $alert['fingerprint'])
                ->first();

            if (! $existing instanceof OwnerAlert) {
                if ($settings->alert_platform_enabled) {
                    OwnerAlert::withoutGlobalScopes()->create([
                        'owner_id' => $ownerId,
                        'fingerprint' => $alert['fingerprint'],
                        'tone' => $alert['tone'],
                        'title' => $alert['title'],
                        'message' => $alert['message'],
                        'url' => $alert['url'],
                    ]);
                }

                continue;
            }

            $reopened = $existing->resolved_at !== null;

            $existing->forceFill([
                'tone' => $alert['tone'],
                'title' => $alert['title'],
                'message' => $alert['message'],
                'url' => $alert['url'],
                'resolved_at' => null,
                'read_at' => $reopened ? null : $existing->read_at,
                'emailed_at' => $reopened ? null : $existing->emailed_at,
            ])->save();
        }

        OwnerAlert::withoutGlobalScopes()
            ->where('owner_id', $ownerId)
            ->whereNull('resolved_at')
            ->when($fingerprints !== [], fn ($query) => $query->whereNotIn('fingerprint', $fingerprints))
            ->when($fingerprints === [], fn ($query) => $query)
            ->update(['resolved_at' => now()]);

        return OwnerAlert::withoutGlobalScopes()
            ->where('owner_id', $ownerId)
            ->whereNull('resolved_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return list<array{fingerprint: string, tone: string, title: string, message: string, url: string|null}>
     */
    public static function collect(?int $ownerId): array
    {
        if ($ownerId === null) {
            return [];
        }

        $settings = OwnerSettings::for($ownerId);
        $alerts = [];

        $vehicles = Vehicle::withoutGlobalScopes()->where('owner_id', $ownerId)->orderBy('plate')->get();
        $drivers = Driver::withoutGlobalScopes()->where('owner_id', $ownerId)->orderBy('last_name')->get();

        foreach ($vehicles as $vehicle) {
            if ($vehicle->status === VehicleStatus::Maintenance) {
                $alerts[] = self::item(
                    'vehicle:'.$vehicle->id.':maintenance',
                    'Véhicule en maintenance',
                    $vehicle->plate.' ('.$vehicle->name().') est en maintenance.',
                    route('vehicles.show', $vehicle),
                );
            }

            if ($vehicle->status === VehicleStatus::Broken) {
                $alerts[] = self::item(
                    'vehicle:'.$vehicle->id.':broken',
                    'Véhicule en panne',
                    $vehicle->plate.' ('.$vehicle->name().') est en panne.',
                    route('vehicles.show', $vehicle),
                );
            }

            if ($vehicle->insurance_expires_on !== null && $vehicle->insurance_expires_on->lt(today())) {
                $alerts[] = self::item(
                    'vehicle:'.$vehicle->id.':insurance-expired',
                    'Assurance échue',
                    'L\'assurance de '.$vehicle->plate.' a expiré le '.$vehicle->insurance_expires_on->format('d/m/Y').'.',
                    route('vehicles.show', $vehicle),
                );
            } elseif ($vehicle->insurance_expires_on !== null && $vehicle->insurance_expires_on->lte(today()->addDays($settings->insurance_alert_days))) {
                $alerts[] = self::item(
                    'vehicle:'.$vehicle->id.':insurance-soon',
                    'Assurance bientôt échue',
                    'L\'assurance de '.$vehicle->plate.' expire le '.$vehicle->insurance_expires_on->format('d/m/Y').'.',
                    route('vehicles.show', $vehicle),
                );
            }

            if ($vehicle->inspection_expires_on !== null && $vehicle->inspection_expires_on->lt(today())) {
                $alerts[] = self::item(
                    'vehicle:'.$vehicle->id.':inspection-expired',
                    'Visite technique échue',
                    'La visite technique de '.$vehicle->plate.' a expiré le '.$vehicle->inspection_expires_on->format('d/m/Y').'.',
                    route('vehicles.show', $vehicle),
                );
            } elseif ($vehicle->inspection_expires_on !== null && $vehicle->inspection_expires_on->lte(today()->addDays($settings->inspection_alert_days))) {
                $alerts[] = self::item(
                    'vehicle:'.$vehicle->id.':inspection-soon',
                    'Visite technique bientôt échue',
                    'La visite technique de '.$vehicle->plate.' expire le '.$vehicle->inspection_expires_on->format('d/m/Y').'.',
                    route('vehicles.show', $vehicle),
                );
            }
        }

        foreach ($drivers as $driver) {
            if ($driver->license_expires_on !== null && $driver->license_expires_on->lt(today())) {
                $alerts[] = self::item(
                    'driver:'.$driver->id.':license-expired',
                    'Permis échu',
                    'Le permis de '.$driver->fullName().' a expiré le '.$driver->license_expires_on->format('d/m/Y').'.',
                    route('drivers.show', $driver),
                );
            } elseif ($driver->license_expires_on !== null && $driver->license_expires_on->lte(today()->addDays($settings->license_alert_days))) {
                $alerts[] = self::item(
                    'driver:'.$driver->id.':license-soon',
                    'Permis bientôt échu',
                    'Le permis de '.$driver->fullName().' expire le '.$driver->license_expires_on->format('d/m/Y').'.',
                    route('drivers.show', $driver),
                );
            }

            if ($driver->status === DriverStatus::Unavailable) {
                $alerts[] = self::item(
                    'driver:'.$driver->id.':unavailable',
                    'Chauffeur indisponible',
                    $driver->fullName().' est indisponible.',
                    route('drivers.show', $driver),
                );
            }

            if ($driver->status === DriverStatus::Suspended) {
                $alerts[] = self::item(
                    'driver:'.$driver->id.':suspended',
                    'Chauffeur suspendu',
                    $driver->fullName().' est suspendu.',
                    route('drivers.show', $driver),
                );
            }
        }

        return $alerts;
    }

    /**
     * @return array{fingerprint: string, tone: string, title: string, message: string, url: string|null}
     */
    private static function item(string $fingerprint, string $title, string $message, ?string $url): array
    {
        return [
            'fingerprint' => $fingerprint,
            'tone' => 'warning',
            'title' => $title,
            'message' => $message,
            'url' => $url,
        ];
    }
}
