<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Owner = 'owner';
    case Manager = 'manager';
    case Accountant = 'accountant';
    case Driver = 'driver';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Owner => 'Propriétaire',
            self::Manager => 'Gestionnaire',
            self::Accountant => 'Comptable',
            self::Driver => 'Chauffeur',
        };
    }
}
