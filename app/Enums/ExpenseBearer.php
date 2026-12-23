<?php

namespace App\Enums;

enum ExpenseBearer: string
{
    case Owner = 'owner';
    case Driver = 'driver';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Propriétaire',
            self::Driver => 'Chauffeur',
        };
    }
}
