<?php

declare(strict_types=1);

namespace App\Contracts\Permit;

interface PermitDashboardStatsProviderInterface
{
    public function getSummary(): PermitDashboardStatsDto;
}
