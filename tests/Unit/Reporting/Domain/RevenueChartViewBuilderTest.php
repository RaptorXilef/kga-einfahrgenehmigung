<?php

declare(strict_types=1);

namespace App\Tests\Unit\Reporting\Domain;

use App\Contracts\Finance\FinanceRevenueRowDto;
use App\Reporting\Domain\RevenueAnalyticsCalculator;
use App\Reporting\Domain\RevenueAnalyticsReport;
use App\Reporting\Domain\RevenueChartViewBuilder;
use App\Reporting\Domain\YearlyRevenueSummary;
use App\SharedKernel\Domain\MoneyCents;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RevenueChartViewBuilderTest extends TestCase
{
    public function testAllZeroYearProducesGracefulBaselineChartWithoutDivisionByZero(): void
    {
        $calculator = new RevenueAnalyticsCalculator();
        $builder = new RevenueChartViewBuilder();

        $report = $calculator->calculate([], 2026);
        $monthly = $builder->buildMonthlyChart($report);

        self::assertSame('Monatsumsaetze 2026', $monthly->title);
        self::assertStringContainsString('0,00 EUR', $monthly->description);
        self::assertSame(720, $monthly->viewBoxWidth);
        self::assertSame(260, $monthly->viewBoxHeight);
        self::assertSame(76, $monthly->plotLeft);
        self::assertSame(700, $monthly->plotRight);
        self::assertSame(216, $monthly->baselineY);
        self::assertFalse($monthly->hasPositiveValues);
        self::assertSame(4000, $monthly->maxScaleCents);
        self::assertCount(5, $monthly->gridLines);
        self::assertSame(216, $monthly->gridLines[0]->y);
        self::assertSame(168, $monthly->gridLines[1]->y);
        self::assertSame(120, $monthly->gridLines[2]->y);
        self::assertSame(72, $monthly->gridLines[3]->y);
        self::assertSame(24, $monthly->gridLines[4]->y);
        self::assertSame('0 EUR', $monthly->gridLines[0]->label);
        self::assertSame('10 EUR', $monthly->gridLines[1]->label);
        self::assertSame('20 EUR', $monthly->gridLines[2]->label);
        self::assertSame('30 EUR', $monthly->gridLines[3]->label);
        self::assertSame('40 EUR', $monthly->gridLines[4]->label);
        self::assertCount(12, $monthly->bars);

        // slotWidth = intdiv(624, 12) = 52; barWidth = intdiv(52*60, 100) = 31; offset = intdiv(21, 2) = 10
        $firstBar = $monthly->bars[0];
        self::assertSame(86, $firstBar->x);
        self::assertSame(31, $firstBar->width);
        self::assertSame(102, $firstBar->labelX);
        self::assertSame(240, $firstBar->labelY);

        foreach ($monthly->bars as $bar) {
            self::assertTrue($bar->isZero);
            self::assertSame(0, $bar->valueCents);
            self::assertSame(2, $bar->height);
            self::assertSame(214, $bar->y);
            self::assertGreaterThanOrEqual($monthly->plotLeft, $bar->x);
            self::assertLessThanOrEqual($monthly->plotRight, $bar->x + $bar->width);
            self::assertStringContainsString('0 Zahlungen', $bar->ariaLabel);
        }
    }

    public function testPositiveMonthlyAndYearlyChartsScaleAndFormatLabelsCleanly(): void
    {
        $calculator = new RevenueAnalyticsCalculator();
        $builder = new RevenueChartViewBuilder();
        $utc = new \DateTimeZone('UTC');

        $rows = [
            new FinanceRevenueRowDto(
                paidAt: new \DateTimeImmutable('2025-06-10 10:00:00', $utc),
                createdAt: new \DateTimeImmutable('2025-06-09 10:00:00', $utc),
                priceCents: 120000,
                discountCents: 0,
                paymentStatus: 'paid',
                lifecycleState: 'active',
                templateKey: 'perm_12',
                templateLabel: 'Dauerkarte',
                vehicleType: 'lkw',
                vehicleTypeLabel: 'LKW',
            ),
            new FinanceRevenueRowDto(
                paidAt: new \DateTimeImmutable('2026-01-15 10:00:00', $utc),
                createdAt: new \DateTimeImmutable('2026-01-14 10:00:00', $utc),
                priceCents: 300,
                discountCents: 0,
                paymentStatus: 'paid',
                lifecycleState: 'active',
                templateKey: 'std_7',
                templateLabel: '7 Tage',
                vehicleType: 'pkw',
                vehicleTypeLabel: 'PKW',
            ),
            new FinanceRevenueRowDto(
                paidAt: new \DateTimeImmutable('2026-07-20 10:00:00', $utc),
                createdAt: new \DateTimeImmutable('2026-07-19 10:00:00', $utc),
                priceCents: 150000,
                discountCents: 0,
                paymentStatus: 'paid',
                lifecycleState: 'active',
                templateKey: 'perm_12',
                templateLabel: 'Dauerkarte',
                vehicleType: 'lkw',
                vehicleTypeLabel: 'LKW',
            ),
            new FinanceRevenueRowDto(
                paidAt: new \DateTimeImmutable('2026-07-22 10:00:00', $utc),
                createdAt: new \DateTimeImmutable('2026-07-21 10:00:00', $utc),
                priceCents: 50000,
                discountCents: 0,
                paymentStatus: 'paid',
                lifecycleState: 'active',
                templateKey: 'perm_6',
                templateLabel: '6 Monate',
                vehicleType: 'lkw',
                vehicleTypeLabel: 'LKW',
            ),
            // Mid-height bar in October: 1000 EUR out of 2000 EUR scale -> height 96px
            new FinanceRevenueRowDto(
                paidAt: new \DateTimeImmutable('2026-10-01 10:00:00', $utc),
                createdAt: new \DateTimeImmutable('2026-10-01 09:00:00', $utc),
                priceCents: 100000,
                discountCents: 0,
                paymentStatus: 'paid',
                lifecycleState: 'active',
                templateKey: 'perm_6',
                templateLabel: '6 Monate',
                vehicleType: 'lkw',
                vehicleTypeLabel: 'LKW',
            ),
        ];

        $report = $calculator->calculate($rows, 2026, 2026);
        $monthly = $builder->buildMonthlyChart($report);
        $yearly = $builder->buildYearlyChart($report);

        self::assertTrue($monthly->hasPositiveValues);
        self::assertSame(200000, $monthly->maxScaleCents);
        self::assertSame('500 EUR', $monthly->gridLines[1]->label);
        self::assertSame('1.000 EUR', $monthly->gridLines[2]->label);
        self::assertSame('1.500 EUR', $monthly->gridLines[3]->label);
        self::assertSame('2.000 EUR', $monthly->gridLines[4]->label);

        // January has tiny 3 EUR vs 2000 EUR max -> clamped to minimum visible positive bar height (4px)
        $janBar = $monthly->bars[0];
        self::assertFalse($janBar->isZero);
        self::assertSame(4, $janBar->height);
        self::assertSame(212, $janBar->y);
        self::assertSame('Januar 2026: 3,00 EUR (1 Zahlung)', $janBar->ariaLabel);

        // July has 2000 EUR (equals maxScale) -> full plot height (192px)
        $julBar = $monthly->bars[6];
        self::assertFalse($julBar->isZero);
        self::assertSame(192, $julBar->height);
        self::assertSame(24, $julBar->y);
        self::assertSame('Juli 2026: 2.000,00 EUR (2 Zahlungen)', $julBar->ariaLabel);

        // October has 1000 EUR (50% of 2000 EUR) -> exact 96px height
        $octBar = $monthly->bars[9];
        self::assertSame(96, $octBar->height);
        self::assertSame(120, $octBar->y);

        // Yearly chart has 2 bars: width capped at 64px (slotWidth 312, offset 124)
        self::assertSame('Jahresvergleich Umsaetze', $yearly->title);
        self::assertCount(2, $yearly->bars);
        self::assertSame(64, $yearly->bars[0]->width);
        self::assertSame(200, $yearly->bars[0]->x);
        self::assertSame(232, $yearly->bars[0]->labelX);
        self::assertSame('2025', $yearly->bars[0]->label);
        self::assertSame('2026', $yearly->bars[1]->label);
        self::assertSame('Jahr 2025: 1.200,00 EUR (1 Zahlung)', $yearly->bars[0]->ariaLabel);
        self::assertSame('Jahr 2026: 3.003,00 EUR (4 Zahlungen)', $yearly->bars[1]->ariaLabel);
        self::assertSame(400000, $yearly->maxScaleCents);
    }

    #[DataProvider('niceScaleProvider')]
    public function testNiceScaleMaxCentsAndAxisFormattingAcrossAllMagnitudeBranches(
        int $maxRawCents,
        int $expectedScaleCents,
        string $expectedTopLabel,
    ): void {
        $calculator = new RevenueAnalyticsCalculator();
        $builder = new RevenueChartViewBuilder();
        $utc = new \DateTimeZone('UTC');

        $report = $calculator->calculate([
            new FinanceRevenueRowDto(
                paidAt: new \DateTimeImmutable('2026-05-01 10:00:00', $utc),
                createdAt: new \DateTimeImmutable('2026-05-01 09:00:00', $utc),
                priceCents: $maxRawCents,
                discountCents: 0,
                paymentStatus: 'paid',
                lifecycleState: 'active',
                templateKey: 'std_7',
                templateLabel: '7 Tage',
                vehicleType: 'pkw',
                vehicleTypeLabel: 'PKW',
            ),
        ], 2026, 2026);

        $chart = $builder->buildMonthlyChart($report);
        self::assertSame($expectedScaleCents, $chart->maxScaleCents);
        self::assertSame($expectedTopLabel, $chart->gridLines[4]->label);
    }

    /**
     * @return iterable<string, array{int, int, string}>
     */
    public static function niceScaleProvider(): iterable
    {
        // stepEuros = 1 (<= magnitude 1)
        yield 'tiny 1 EUR' => [100, 400, '4 EUR'];
        yield '4 EUR exact' => [400, 400, '4 EUR'];
        // rawStepCents = 101 -> stepEuros = 2 (== magnitude 1 * 2)
        yield '4.01 EUR rounds to 2 EUR step' => [401, 800, '8 EUR'];
        // stepEuros = 100 (== magnitude 100, exact 3-digit top label '400 EUR')
        yield 'exact 400 EUR (3 digits)' => [40000, 40000, '400 EUR'];
        // stepEuros = 1000 (== magnitude 1000, tests while loop reaching 1000)
        yield 'exact 4000 EUR (4 digits)' => [400000, 400000, '4.000 EUR'];
        // stepEuros = 200 (== magnitude 100 * 2)
        yield 'exact 800 EUR' => [80000, 80000, '800 EUR'];
        // stepEuros = 201 (> magnitude 100 * 2, <= magnitude 100 * 5)
        yield '804 EUR jumps to 2000 EUR' => [80400, 200000, '2.000 EUR'];
        // stepEuros = 500 (== magnitude 100 * 5)
        yield 'exact 2000 EUR' => [200000, 200000, '2.000 EUR'];
        // stepEuros = 501 (> magnitude 100 * 5 -> default magnitude * 10)
        yield '2004 EUR jumps to 4000 EUR' => [200400, 400000, '4.000 EUR'];
    }

    public function testRoundingAndEmptySeriesAndNarrowBarWidthFloor(): void
    {
        $builder = new RevenueChartViewBuilder();

        // Empty yearly summaries -> zero bars, zero division-by-zero
        $emptyReport = new RevenueAnalyticsReport(
            selectedYear: 2026,
            availableYears: [],
            monthlyBuckets: [],
            selectedYearSummary: new YearlyRevenueSummary(2026, MoneyCents::zero(), MoneyCents::zero(), 0, MoneyCents::zero()),
            yearlySummaries: [],
            byTemplate: [],
            byVehicleType: [],
        );
        $emptyYearly = $builder->buildYearlyChart($emptyReport);
        self::assertSame([], $emptyYearly->bars);
        self::assertFalse($emptyYearly->hasPositiveValues);

        // 35 years -> slotWidth = intdiv(624, 35) = 17, 60% = 10 -> clamped to MIN width 12px!
        $manySummaries = [];
        for ($y = 1995; $y < 2030; ++$y) {
            $cents = $y === 2025 ? 25000 : 12000;
            $manySummaries[] = new YearlyRevenueSummary($y, MoneyCents::fromCents($cents), MoneyCents::zero(), 1, MoneyCents::fromCents($cents));
        }
        $manyReport = new RevenueAnalyticsReport(
            selectedYear: 2025,
            availableYears: range(1995, 2029),
            monthlyBuckets: [],
            selectedYearSummary: $manySummaries[30],
            yearlySummaries: $manySummaries,
            byTemplate: [],
            byVehicleType: [],
        );
        $manyChart = $builder->buildYearlyChart($manyReport);
        self::assertCount(35, $manyChart->bars);
        self::assertSame(12, $manyChart->bars[0]->width);
        // scale = 40000 (400 EUR), 12000 cents -> intdiv(12000*192 + 20000, 40000) = 58
        self::assertSame(58, $manyChart->bars[0]->height);
        // 25000 cents -> intdiv(25000*192 + 20000, 40000) = 120
        self::assertSame(120, $manyChart->bars[30]->height);
    }
}
