<?php

declare(strict_types=1);

namespace App\Voucher\Domain;

enum VoucherStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case SCHEDULED = 'scheduled';
    case EXPIRED = 'expired';
    case EXHAUSTED = 'exhausted';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Aktiv',
            self::INACTIVE => 'Deaktiviert',
            self::SCHEDULED => 'Geplant',
            self::EXPIRED => 'Abgelaufen',
            self::EXHAUSTED => 'Aufgebraucht',
        };
    }
}
