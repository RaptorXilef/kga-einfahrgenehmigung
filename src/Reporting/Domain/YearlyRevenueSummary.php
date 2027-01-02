<?php

declare(strict_types=1);

namespace App\Reporting\Domain;

use App\SharedKernel\Domain\MoneyCents;

final readonly class YearlyRevenueSummary
{
    public function __construct(
        public int $year,
        public MoneyCents $revenue,
        public MoneyCents $discount,
        public int $paidCount,
        public MoneyCents $averageRevenue,
    ) {
    }
}
