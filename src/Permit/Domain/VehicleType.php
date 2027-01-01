<?php

declare(strict_types=1);

namespace App\Permit\Domain;

enum VehicleType: string
{
    case PKW = 'pkw';
    case LKW = 'lkw';
    case SHARING = 'sharing';

    public function showsCompany(): bool
    {
        return match ($this) {
            self::LKW, self::SHARING => true,
            self::PKW => false,
        };
    }

    public function requiresLicensePlate(): bool
    {
        return $this === self::PKW;
    }

    public function label(): string
    {
        return match ($this) {
            self::PKW => 'Privat PKW',
            self::LKW => 'Lieferant / Firma / LKW',
            self::SHARING => 'Privat (Leihfahrzeug/Car-Sharing)',
        };
    }
}
