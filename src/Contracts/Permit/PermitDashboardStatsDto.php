<?php

declare(strict_types=1);

namespace App\Contracts\Permit;

final readonly class PermitDashboardStatsDto
{
    public function __construct(
        public int $activeToday,
        public int $unpaidCount,
        public int $suspendedCount,
        public int $totalActive,
    ) {
    }
}
