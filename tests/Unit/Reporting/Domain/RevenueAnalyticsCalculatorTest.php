<?php

declare(strict_types=1);

namespace App\Tests\Unit\Reporting\Domain;

use App\Contracts\Finance\FinanceRevenueRowDto;
use App\Reporting\Domain\RevenueAnalyticsCalculator;
use PHPUnit\Framework\TestCase;

final class RevenueAnalyticsCalculatorTest extends TestCase
{
    public function testYearRolloverUtcToBerlinBucketsDec31AndJan01Accurately(): void
    {
        $calculator = new RevenueAnalyticsCalculator();
        $utc = new \DateTimeZone('UTC');

        $rows = [
            // 2026-12-31 22:30 UTC == 2026-12-31 23:30 CET -> MUST land in 2026-12
            $this->makeRow(
                paidAt: new \DateTimeImmutable('2026-12-31 22:30:00', $utc),
                priceCents: 300,
                discountCents: 100,
                templateKey: 'std_7',
                templateLabel: 'Ausnahmegenehmigung 7 Tage',
                vehicleType: 'pkw',
                vehicleTypeLabel: 'Privat PKW',
            ),
            // 2026-12-31 23:15 UTC == 2027-01-01 00:15 CET -> MUST land in 2027-01
            $this->makeRow(
                paidAt: new \DateTimeImmutable('2026-12-31 23:15:00', $utc),
                priceCents: 500,
                discountCents: 0,
                templateKey: 'std_14',
                templateLabel: 'Ausnahmegenehmigung 14 Tage',
                vehicleType: 'lkw',
                vehicleTypeLabel: 'Lieferant / Firma / LKW',
            ),
        ];

        $report2026 = $calculator->calculate($rows, 2026, 2027);
        self::assertSame(2026, $report2026->selectedYear);
        self::assertSame([2026, 2027], $report2026->availableYears);
        self::assertCount(12, $report2026->monthlyBuckets);

        $dec2026 = $report2026->monthBucket(12);
        self::assertNotNull($dec2026);
        self::assertSame('2026-12', $dec2026->monthKey);
        self::assertSame('Dez', $dec2026->shortLabel);
        self::assertSame('Dezember', $dec2026->fullLabel);
        self::assertSame(300, $dec2026->revenue->cents());
        self::assertSame(100, $dec2026->discount->cents());
        self::assertSame(1, $dec2026->paidCount);
        self::assertSame(300, $report2026->selectedYearSummary->revenue->cents());
        self::assertSame(100, $report2026->selectedYearSummary->discount->cents());
        self::assertSame(1, $report2026->selectedYearSummary->paidCount);
        self::assertSame(300, $report2026->selectedYearSummary->averageRevenue->cents());

        // All other 11 months in 2026 MUST be zero-filled.
        for ($month = 1; $month <= 11; ++$month) {
            $bucket = $report2026->monthBucket($month);
            self::assertNotNull($bucket);
            self::assertSame(0, $bucket->revenue->cents());
            self::assertSame(0, $bucket->discount->cents());
            self::assertSame(0, $bucket->paidCount);
        }
        self::assertNull($report2026->monthBucket(13));

        $report2027 = $calculator->calculate($rows, 2027, 2027);
        $jan2027 = $report2027->monthBucket(1);
        self::assertNotNull($jan2027);
        self::assertSame('2027-01', $jan2027->monthKey);
        self::assertSame('Jan', $jan2027->shortLabel);
        self::assertSame('Januar', $jan2027->fullLabel);
        self::assertSame(500, $jan2027->revenue->cents());
        self::assertSame(1, $jan2027->paidCount);
        self::assertSame(500, $report2027->selectedYearSummary->revenue->cents());

        // Cross-year created_at (2025) vs paid_at (2026) MUST bucket strictly by paid_at!
        $crossYearRow = new FinanceRevenueRowDto(
            paidAt: new \DateTimeImmutable('2026-01-05 10:00:00', $utc),
            createdAt: new \DateTimeImmutable('2025-12-20 10:00:00', $utc),
            priceCents: 400,
            discountCents: 0,
            paymentStatus: 'paid',
            lifecycleState: 'active',
            templateKey: 'std_7',
            templateLabel: 'Ausnahmegenehmigung 7 Tage',
            vehicleType: 'pkw',
            vehicleTypeLabel: 'Privat PKW',
        );
        self::assertSame('2025', $crossYearRow->createdAt->format('Y'));
        $crossYearReport = $calculator->calculate([$crossYearRow], 2026);
        self::assertSame([2026], $crossYearReport->availableYears);
        self::assertSame(400, $crossYearReport->monthBucket(1)?->revenue->cents());
    }

    public function testLeapYearDstAnonymizedExclusionAndExactSumParity(): void
    {
        $calculator = new RevenueAnalyticsCalculator();
        $utc = new \DateTimeZone('UTC');

        $rows = [
            // Cancelled paid permit FIRST -> MUST continue (not break!)
            $this->makeRow(
                paidAt: new \DateTimeImmutable('2024-05-15 10:00:00', $utc),
                priceCents: 9999,
                lifecycleState: 'cancelled',
            ),
            // Unpaid permit -> MUST continue
            $this->makeRow(
                paidAt: new \DateTimeImmutable('2024-06-15 10:00:00', $utc),
                priceCents: 8888,
                paymentStatus: 'unpaid',
            ),
            // Paid with null paidAt -> MUST continue
            $this->makeRow(
                paidAt: null,
                priceCents: 7777,
                paymentStatus: 'paid',
            ),
            // Newer year BEFORE older year -> MUST sort chronologically ascending ([2024, 2025, 2026])!
            $this->makeRow(
                paidAt: new \DateTimeImmutable('2025-04-10 10:00:00', $utc),
                priceCents: 600,
                discountCents: 0,
            ),
            // Leap day 2024-02-29 22:55 UTC (23:55 CET -> Feb 2024)
            $this->makeRow(
                paidAt: new \DateTimeImmutable('2024-02-29 22:55:00', $utc),
                priceCents: 1000,
                discountCents: 200,
                templateKey: 'std_30',
                templateLabel: 'Ausnahmegenehmigung 1 Monat',
                vehicleType: 'pkw',
                vehicleTypeLabel: 'Privat PKW',
            ),
            // Zero-price and negative defensive guard row in March 2024 (same template/vehicle as next row!)
            $this->makeRow(
                paidAt: new \DateTimeImmutable('2024-03-01 10:00:00', $utc),
                priceCents: -100,
                discountCents: -50,
                templateKey: 'z_perm_3',
                templateLabel: 'Dauereinfahrgenehmigung (1 Quartal)',
                vehicleType: 'lkw',
                vehicleTypeLabel: 'Lieferant / Firma / LKW',
            ),
            // DST spring transition 2024-03-31 00:30 UTC (01:30 CET -> Mar 2024)
            $this->makeRow(
                paidAt: new \DateTimeImmutable('2024-03-31 00:30:00', $utc),
                priceCents: 1200,
                discountCents: 300,
                templateKey: 'z_perm_3',
                templateLabel: 'Dauereinfahrgenehmigung (1 Quartal)',
                vehicleType: 'lkw',
                vehicleTypeLabel: 'Lieferant / Firma / LKW',
            ),
            // Second positive row in Mar 2024 with SAME template & vehicle -> proves += accumulation and ++ count!
            $this->makeRow(
                paidAt: new \DateTimeImmutable('2024-03-31 12:00:00', $utc),
                priceCents: 800,
                discountCents: 200,
                templateKey: 'z_perm_3',
                templateLabel: 'Dauereinfahrgenehmigung (1 Quartal)',
                vehicleType: 'lkw',
                vehicleTypeLabel: 'Lieferant / Firma / LKW',
            ),
            // Anonymized archived paid permit (still counted!) with same revenue as std_30 for tie-breaker sort check
            $this->makeRow(
                paidAt: new \DateTimeImmutable('2024-10-27 01:30:00', $utc),
                priceCents: 1000,
                discountCents: 0,
                lifecycleState: 'archived',
                templateKey: 'std_14',
                templateLabel: 'Ausnahmegenehmigung 14 Tage',
                vehicleType: 'sharing',
                vehicleTypeLabel: 'Privat (Leihfahrzeug/Car-Sharing)',
            ),
        ];

        $report = $calculator->calculate($rows, 2024, 2026);

        self::assertSame([2024, 2025, 2026], $report->availableYears);
        self::assertCount(3, $report->yearlySummaries);
        self::assertSame(2024, $report->yearlySummaries[0]->year);
        self::assertSame(2025, $report->yearlySummaries[1]->year);
        self::assertSame(2026, $report->yearlySummaries[2]->year);
        self::assertSame(0, $report->yearlySummaries[2]->revenue->cents());
        self::assertSame(0, $report->yearlySummaries[2]->discount->cents());
        self::assertSame(0, $report->yearlySummaries[2]->paidCount);
        self::assertSame(0, $report->yearlySummaries[2]->averageRevenue->cents());

        self::assertSame(4000, $report->selectedYearSummary->revenue->cents());
        self::assertSame(700, $report->selectedYearSummary->discount->cents());
        self::assertSame(5, $report->selectedYearSummary->paidCount);
        self::assertSame(800, $report->selectedYearSummary->averageRevenue->cents());

        $feb = $report->monthBucket(2);
        self::assertNotNull($feb);
        self::assertSame(1000, $feb->revenue->cents());
        self::assertSame(1, $feb->paidCount);

        $mar = $report->monthBucket(3);
        self::assertNotNull($mar);
        self::assertSame(2000, $mar->revenue->cents());
        self::assertSame(500, $mar->discount->cents());
        self::assertSame(3, $mar->paidCount);

        $oct = $report->monthBucket(10);
        self::assertNotNull($oct);
        self::assertSame(1000, $oct->revenue->cents());

        // Exact sum parity across monthly buckets, template breakdown, and vehicle breakdown
        $monthRevenueSum = 0;
        $monthCountSum = 0;
        $monthDiscountSum = 0;
        foreach ($report->monthlyBuckets as $bucket) {
            $monthRevenueSum += $bucket->revenue->cents();
            $monthCountSum += $bucket->paidCount;
            $monthDiscountSum += $bucket->discount->cents();
        }
        self::assertSame($report->selectedYearSummary->revenue->cents(), $monthRevenueSum);
        self::assertSame($report->selectedYearSummary->paidCount, $monthCountSum);
        self::assertSame($report->selectedYearSummary->discount->cents(), $monthDiscountSum);

        // Breakdown sorting: revenue DESC (z_perm_3 2000 > std_14/std_30 1000), tie-breaker key ASC (std_14 before std_30)
        self::assertCount(3, $report->byTemplate);
        self::assertSame('z_perm_3', $report->byTemplate[0]->key);
        self::assertSame(2000, $report->byTemplate[0]->revenue->cents());
        self::assertSame(500, $report->byTemplate[0]->discount->cents());
        self::assertSame(3, $report->byTemplate[0]->paidCount);
        self::assertSame('std_14', $report->byTemplate[1]->key);
        self::assertSame(0, $report->byTemplate[1]->discount->cents());
        self::assertSame(1, $report->byTemplate[1]->paidCount);
        self::assertSame('std_30', $report->byTemplate[2]->key);
        self::assertSame(200, $report->byTemplate[2]->discount->cents());
        self::assertSame(1, $report->byTemplate[2]->paidCount);

        $templateRevenueSum = 0;
        foreach ($report->byTemplate as $item) {
            $templateRevenueSum += $item->revenue->cents();
        }
        self::assertSame($report->selectedYearSummary->revenue->cents(), $templateRevenueSum);

        self::assertCount(3, $report->byVehicleType);
        self::assertSame('lkw', $report->byVehicleType[0]->key);
        self::assertSame(2000, $report->byVehicleType[0]->revenue->cents());
        self::assertSame(500, $report->byVehicleType[0]->discount->cents());
        self::assertSame(3, $report->byVehicleType[0]->paidCount);
        self::assertSame('pkw', $report->byVehicleType[1]->key);
        self::assertSame(200, $report->byVehicleType[1]->discount->cents());
        self::assertSame(1, $report->byVehicleType[1]->paidCount);
        self::assertSame('sharing', $report->byVehicleType[2]->key);
        self::assertSame(0, $report->byVehicleType[2]->discount->cents());
        self::assertSame(1, $report->byVehicleType[2]->paidCount);

        $vehicleRevenueSum = 0;
        foreach ($report->byVehicleType as $item) {
            $vehicleRevenueSum += $item->revenue->cents();
        }
        self::assertSame($report->selectedYearSummary->revenue->cents(), $vehicleRevenueSum);
    }

    public function testEmptyYearProducesTwelveZeroFilledMonthsAndSelectedYearSummary(): void
    {
        $calculator = new RevenueAnalyticsCalculator();
        $report = $calculator->calculate([], 2027);

        self::assertSame([2027], $report->availableYears);
        self::assertCount(12, $report->monthlyBuckets);
        self::assertSame(0, $report->selectedYearSummary->revenue->cents());
        self::assertSame(0, $report->selectedYearSummary->discount->cents());
        self::assertSame(0, $report->selectedYearSummary->paidCount);
        self::assertSame(0, $report->selectedYearSummary->averageRevenue->cents());
        self::assertSame([], $report->byTemplate);
        self::assertSame([], $report->byVehicleType);
    }

    private function makeRow(
        ?\DateTimeImmutable $paidAt,
        int $priceCents,
        int $discountCents = 0,
        string $paymentStatus = 'paid',
        string $lifecycleState = 'active',
        string $templateKey = 'std_7',
        string $templateLabel = 'Ausnahmegenehmigung 7 Tage',
        string $vehicleType = 'pkw',
        string $vehicleTypeLabel = 'Privat PKW',
    ): FinanceRevenueRowDto {
        return new FinanceRevenueRowDto(
            paidAt: $paidAt,
            createdAt: $paidAt ?? new \DateTimeImmutable('2026-01-01 10:00:00', new \DateTimeZone('UTC')),
            priceCents: $priceCents,
            discountCents: $discountCents,
            paymentStatus: $paymentStatus,
            lifecycleState: $lifecycleState,
            templateKey: $templateKey,
            templateLabel: $templateLabel,
            vehicleType: $vehicleType,
            vehicleTypeLabel: $vehicleTypeLabel,
        );
    }
}
