<?php

namespace App\Enums;

enum ExpenseCategory: string
{
    case Fuel = 'fuel';
    case Repair = 'repair';
    case Maintenance = 'maintenance';
    case Parts = 'parts';
    case Tires = 'tires';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Fuel => 'Carburant',
            self::Repair => 'Réparations mécaniques',
            self::Maintenance => 'Entretien et vidange',
            self::Parts => 'Pièces',
            self::Tires => 'Pneumatiques',
            self::Other => 'Autres charges',
        };
    }

    public function chargedToOwner(): bool
    {
        return true;
    }
}
