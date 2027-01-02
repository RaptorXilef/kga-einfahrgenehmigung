<?php

declare(strict_types=1);

namespace App\Reporting\Domain;

use App\Contracts\Finance\FinanceRevenueRowDto;
use App\SharedKernel\Domain\MoneyCents;
use App\SharedKernel\Domain\Time\AppTimezone;

final readonly class RevenueAnalyticsCalculator
{
    /** @var array<int, array{short: string, full: string}> */
    private const array MONTHS = [
        1 => ['short' => 'Jan', 'full' => 'Januar'],
        2 => ['short' => 'Feb', 'full' => 'Februar'],
        3 => ['short' => 'Mrz', 'full' => 'Maerz'],
        4 => ['short' => 'Apr', 'full' => 'April'],
        5 => ['short' => 'Mai', 'full' => 'Mai'],
        6 => ['short' => 'Jun', 'full' => 'Juni'],
        7 => ['short' => 'Jul', 'full' => 'Juli'],
        8 => ['short' => 'Aug', 'full' => 'August'],
        9 => ['short' => 'Sep', 'full' => 'September'],
        10 => ['short' => 'Okt', 'full' => 'Oktober'],
        11 => ['short' => 'Nov', 'full' => 'November'],
        12 => ['short' => 'Dez', 'full' => 'Dezember'],
    ];

    /**
     * Aggregates paid non-cancelled permits strictly in integer cents using Europe/Berlin year/month bucketing.
     *
     * @param list<FinanceRevenueRowDto> $rows
     */
    public function calculate(array $rows, int $selectedYear, ?int $currentYear = null): RevenueAnalyticsReport
    {
        $berlinTz = AppTimezone::default();

        /** @var array<int, array{revenue: int, discount: int, count: int}> $yearTotals */
        $yearTotals = [];

        /** @var array<int, array{revenue: int, discount: int, count: int}> $selectedMonths */
        $selectedMonths = [];

        /** @var array<string, array{label: string, revenue: int, discount: int, count: int}> $templateBuckets */
        $templateBuckets = [];

        /** @var array<string, array{label: string, revenue: int, discount: int, count: int}> $vehicleBuckets */
        $vehicleBuckets = [];

        foreach ($rows as $row) {
            if ($row->paymentStatus !== 'paid' || $row->paidAt === null || $row->lifecycleState === 'cancelled') {
                continue;
            }

            $paidLocal = $row->paidAt->setTimezone($berlinTz);
            $year = (int) $paidLocal->format('Y');
            $month = (int) $paidLocal->format('n');
            $revenueCents = max(0, $row->priceCents);
            $discountCents = max(0, $row->discountCents);

            if (!isset($yearTotals[$year])) {
                $yearTotals[$year] = ['revenue' => 0, 'discount' => 0, 'count' => 0];
            }

            $yearTotals[$year]['revenue'] += $revenueCents;
            $yearTotals[$year]['discount'] += $discountCents;
            ++$yearTotals[$year]['count'];

            if ($year !== $selectedYear) {
                continue;
            }

            if (!isset($selectedMonths[$month])) {
                $selectedMonths[$month] = ['revenue' => 0, 'discount' => 0, 'count' => 0];
            }

            $selectedMonths[$month]['revenue'] += $revenueCents;
            $selectedMonths[$month]['discount'] += $discountCents;
            ++$selectedMonths[$month]['count'];

            if (!isset($templateBuckets[$row->templateKey])) {
                $templateBuckets[$row->templateKey] = [
                    'label' => $row->templateLabel,
                    'revenue' => 0,
                    'discount' => 0,
                    'count' => 0,
                ];
            }
            $templateBuckets[$row->templateKey]['revenue'] += $revenueCents;
            $templateBuckets[$row->templateKey]['discount'] += $discountCents;
            ++$templateBuckets[$row->templateKey]['count'];

            if (!isset($vehicleBuckets[$row->vehicleType])) {
                $vehicleBuckets[$row->vehicleType] = [
                    'label' => $row->vehicleTypeLabel,
                    'revenue' => 0,
                    'discount' => 0,
                    'count' => 0,
                ];
            }
            $vehicleBuckets[$row->vehicleType]['revenue'] += $revenueCents;
            $vehicleBuckets[$row->vehicleType]['discount'] += $discountCents;
            ++$vehicleBuckets[$row->vehicleType]['count'];
        }

        if (!isset($yearTotals[$selectedYear])) {
            $yearTotals[$selectedYear] = ['revenue' => 0, 'discount' => 0, 'count' => 0];
        }

        if ($currentYear !== null && !isset($yearTotals[$currentYear])) {
            $yearTotals[$currentYear] = ['revenue' => 0, 'discount' => 0, 'count' => 0];
        }

        ksort($yearTotals);

        $availableYears = array_keys($yearTotals);
        $yearlySummaries = [];
        $selectedYearSummary = null;

        foreach ($yearTotals as $year => $totals) {
            $summary = $this->buildYearSummary($year, $totals['revenue'], $totals['discount'], $totals['count']);
            $yearlySummaries[] = $summary;
            if ($year === $selectedYear) {
                $selectedYearSummary = $summary;
            }
        }

        assert($selectedYearSummary instanceof YearlyRevenueSummary);

        $monthlyBuckets = [];
        for ($month = 1; $month <= 12; ++$month) {
            $meta = self::MONTHS[$month];
            $totals = $selectedMonths[$month] ?? ['revenue' => 0, 'discount' => 0, 'count' => 0];
            $monthlyBuckets[] = new MonthlyRevenueBucket(
                year: $selectedYear,
                month: $month,
                monthKey: sprintf('%04d-%02d', $selectedYear, $month),
                shortLabel: $meta['short'],
                fullLabel: $meta['full'],
                revenue: MoneyCents::fromCents($totals['revenue']),
                discount: MoneyCents::fromCents($totals['discount']),
                paidCount: $totals['count'],
            );
        }

        return new RevenueAnalyticsReport(
            selectedYear: $selectedYear,
            availableYears: $availableYears,
            monthlyBuckets: $monthlyBuckets,
            selectedYearSummary: $selectedYearSummary,
            yearlySummaries: $yearlySummaries,
            byTemplate: $this->buildBreakdownList($templateBuckets),
            byVehicleType: $this->buildBreakdownList($vehicleBuckets),
        );
    }

    private function buildYearSummary(int $year, int $revenueCents, int $discountCents, int $paidCount): YearlyRevenueSummary
    {
        $averageCents = $paidCount > 0 ? intdiv($revenueCents, $paidCount) : 0;

        return new YearlyRevenueSummary(
            year: $year,
            revenue: MoneyCents::fromCents($revenueCents),
            discount: MoneyCents::fromCents($discountCents),
            paidCount: $paidCount,
            averageRevenue: MoneyCents::fromCents($averageCents),
        );
    }

    /**
     * @param array<string, array{label: string, revenue: int, discount: int, count: int}> $buckets
     *
     * @return list<BreakdownRevenueItem>
     */
    private function buildBreakdownList(array $buckets): array
    {
        $items = [];
        foreach ($buckets as $key => $data) {
            $items[] = new BreakdownRevenueItem(
                key: $key,
                label: $data['label'],
                revenue: MoneyCents::fromCents($data['revenue']),
                discount: MoneyCents::fromCents($data['discount']),
                paidCount: $data['count'],
            );
        }

        usort($items, static function (BreakdownRevenueItem $a, BreakdownRevenueItem $b): int {
            $revenueDiff = $b->revenue->cents() <=> $a->revenue->cents();
            if ($revenueDiff !== 0) {
                return $revenueDiff;
            }

            return strcmp($a->key, $b->key);
        });

        return $items;
    }
}
