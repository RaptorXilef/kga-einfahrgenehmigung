<?php

declare(strict_types=1);

namespace App\Reporting\Domain;

use App\SharedKernel\Domain\MoneyCents;

final readonly class MonthlyRevenueBucket
{
    public function __construct(
        public int $year,
        public int $month,
        public string $monthKey,
        public string $shortLabel,
        public string $fullLabel,
        public MoneyCents $revenue,
        public MoneyCents $discount,
        public int $paidCount,
    ) {
    }
}
