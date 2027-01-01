<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Persistence;

use App\Contracts\Permit\PermitDashboardStatsDto;
use App\Contracts\Permit\PermitDashboardStatsProviderInterface;
use App\Permit\Infrastructure\Persistence\Repository\PermitRepository;
use App\SharedKernel\Domain\ClockInterface;

final readonly class PermitDashboardStatsProvider implements PermitDashboardStatsProviderInterface
{
    public function __construct(
        private PermitRepository $permitRepository,
        private ClockInterface $clock,
    ) {
    }

    public function getSummary(): PermitDashboardStatsDto
    {
        $summary = $this->permitRepository->getDashboardSummary($this->clock->now());

        return new PermitDashboardStatsDto(
            activeToday: $summary['activeToday'],
            unpaidCount: $summary['unpaidCount'],
            suspendedCount: $summary['suspendedCount'],
            totalActive: $summary['totalActive'],
        );
    }
}
