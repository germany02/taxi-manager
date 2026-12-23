<?php

namespace App\Enums;

enum VehicleStatus: string
{
    case Available = 'available';
    case Assigned = 'assigned';
    case Broken = 'broken';
    case Maintenance = 'maintenance';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponible',
            self::Assigned => 'Affecté',
            self::Broken => 'En panne',
            self::Maintenance => 'En maintenance',
        };
    }
}
