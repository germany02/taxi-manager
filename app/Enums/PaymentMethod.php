<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Mobile = 'mobile';
    case Card = 'card';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Espèces',
            self::Mobile => 'Mobile money',
            self::Card => 'Carte',
            self::Other => 'Autre',
        };
    }
}
