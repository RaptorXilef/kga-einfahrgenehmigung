<?php

declare(strict_types=1);

namespace App\Permit\Domain;

enum PermitCheckStatus: string
{
    case VALID = 'valid';
    case REST_TIME = 'rest_time';
    case FUTURE = 'future';
    case EXPIRED = 'expired';
    case UNPAID = 'unpaid';
    case SUSPENDED = 'suspended';
    case CANCELLED = 'cancelled';
    case NOT_FOUND = 'not_found';

    public function isEntryAllowed(): bool
    {
        return $this === self::VALID;
    }

    public function highLevelCategory(): string
    {
        return match ($this) {
            self::VALID => 'valid',
            self::REST_TIME => 'rest_time',
            self::SUSPENDED => 'suspended',
            self::FUTURE, self::EXPIRED, self::UNPAID, self::CANCELLED, self::NOT_FOUND => 'invalid',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::VALID => 'Gueltig',
            self::REST_TIME => 'Ruhezeit / Ausserhalb der Einfahrzeiten',
            self::FUTURE => 'Noch nicht gueltig',
            self::EXPIRED => 'Abgelaufen',
            self::UNPAID => 'Zahlung ausstehend',
            self::SUSPENDED => 'Gesperrt',
            self::CANCELLED => 'Storniert',
            self::NOT_FOUND => 'Nicht gefunden',
        };
    }
}
