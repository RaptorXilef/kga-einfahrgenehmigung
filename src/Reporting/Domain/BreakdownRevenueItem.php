<?php

declare(strict_types=1);

namespace App\Reporting\Domain;

use App\SharedKernel\Domain\MoneyCents;

final readonly class BreakdownRevenueItem
{
    public function __construct(
        public string $key,
        public string $label,
        public MoneyCents $revenue,
        public MoneyCents $discount,
        public int $paidCount,
    ) {
    }
}
