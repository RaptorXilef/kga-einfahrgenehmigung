<?php

declare(strict_types=1);

namespace App\Voucher\Domain;

use App\SharedKernel\Domain\MoneyCents;

enum VoucherDiscountType: string
{
    case FREE = 'free';
    case PERCENT = 'percent';
    case FIXED_CENTS = 'fixed_cents';

    public function label(): string
    {
        return match ($this) {
            self::FREE => 'Kostenlos (100 %)',
            self::PERCENT => 'Prozentrabatt',
            self::FIXED_CENTS => 'Festbetrag',
        };
    }

    public function formatDiscountLabel(int $discountValue): string
    {
        return match ($this) {
            self::FREE => 'Kostenlos (100 %)',
            self::PERCENT => sprintf('%d %% Rabatt', $discountValue),
            self::FIXED_CENTS => sprintf('Festbetrag (-%s)', MoneyCents::fromCents($discountValue)->toEuroFormatted()),
        };
    }
}
