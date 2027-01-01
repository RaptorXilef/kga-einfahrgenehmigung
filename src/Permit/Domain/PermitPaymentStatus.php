<?php

declare(strict_types=1);

namespace App\Permit\Domain;

enum PermitPaymentStatus: string
{
    case UNPAID = 'unpaid';
    case PAID = 'paid';
    case FREE = 'free';
    case WAIVED = 'waived';

    public function isSettled(): bool
    {
        return match ($this) {
            self::PAID, self::FREE, self::WAIVED => true,
            self::UNPAID => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::UNPAID => 'Offen',
            self::PAID => 'Bezahlt',
            self::FREE => 'Kostenfrei',
            self::WAIVED => 'Erlassen',
        };
    }
}
