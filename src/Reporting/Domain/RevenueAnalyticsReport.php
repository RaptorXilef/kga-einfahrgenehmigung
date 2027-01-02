<?php

declare(strict_types=1);

namespace App\Reporting\Domain;

final readonly class RevenueAnalyticsReport
{
    /**
     * @param list<int>                  $availableYears
     * @param list<MonthlyRevenueBucket> $monthlyBuckets
     * @param list<YearlyRevenueSummary> $yearlySummaries
     * @param list<BreakdownRevenueItem> $byTemplate
     * @param list<BreakdownRevenueItem> $byVehicleType
     */
    public function __construct(
        public int $selectedYear,
        public array $availableYears,
        public array $monthlyBuckets,
        public YearlyRevenueSummary $selectedYearSummary,
        public array $yearlySummaries,
        public array $byTemplate,
        public array $byVehicleType,
    ) {
    }

    public function monthBucket(int $month): ?MonthlyRevenueBucket
    {
        foreach ($this->monthlyBuckets as $bucket) {
            if ($bucket->month === $month) {
                return $bucket;
            }
        }

        return null;
    }
}
