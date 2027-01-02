<?php

declare(strict_types=1);

namespace App\Reporting\Domain;

use App\SharedKernel\Domain\MoneyCents;

final readonly class RevenueChartViewBuilder
{
    private const int VIEWBOX_WIDTH = 720;
    private const int VIEWBOX_HEIGHT = 260;
    private const int PLOT_LEFT = 76;
    private const int PLOT_RIGHT = 700;
    private const int PLOT_TOP = 24;
    private const int BASELINE_Y = 216;
    private const int LABEL_Y = 240;
    private const int GRID_STEPS = 4;
    private const int MIN_POSITIVE_BAR_HEIGHT = 4;
    private const int ZERO_BAR_HEIGHT = 2;

    public function buildMonthlyChart(RevenueAnalyticsReport $report): SvgBarChartView
    {
        $entries = [];
        foreach ($report->monthlyBuckets as $bucket) {
            $countLabel = $bucket->paidCount === 1 ? '1 Zahlung' : sprintf('%d Zahlungen', $bucket->paidCount);
            $entries[] = [
                'label' => $bucket->shortLabel,
                'cents' => $bucket->revenue->cents(),
                'count' => $bucket->paidCount,
                'formatted' => $bucket->revenue->toEuroFormatted(),
                'ariaLabel' => sprintf(
                    '%s %d: %s (%s)',
                    $bucket->fullLabel,
                    $bucket->year,
                    $bucket->revenue->toEuroFormatted(),
                    $countLabel,
                ),
            ];
        }

        return $this->buildChart(
            title: sprintf('Monatsumsaetze %d', $report->selectedYear),
            description: sprintf(
                'Bezahlte Einfahrgenehmigungen nach Zahlungsmonat (Europe/Berlin) fuer %d, gesamt %s.',
                $report->selectedYear,
                $report->selectedYearSummary->revenue->toEuroFormatted(),
            ),
            entries: $entries,
        );
    }

    public function buildYearlyChart(RevenueAnalyticsReport $report): SvgBarChartView
    {
        $entries = [];
        foreach ($report->yearlySummaries as $summary) {
            $countLabel = $summary->paidCount === 1 ? '1 Zahlung' : sprintf('%d Zahlungen', $summary->paidCount);
            $entries[] = [
                'label' => (string) $summary->year,
                'cents' => $summary->revenue->cents(),
                'count' => $summary->paidCount,
                'formatted' => $summary->revenue->toEuroFormatted(),
                'ariaLabel' => sprintf(
                    'Jahr %d: %s (%s)',
                    $summary->year,
                    $summary->revenue->toEuroFormatted(),
                    $countLabel,
                ),
            ];
        }

        return $this->buildChart(
            title: 'Jahresvergleich Umsaetze',
            description: sprintf(
                'Jaehrliche Gesamteinnahmen bezahlter Einfahrgenehmigungen ueber %d Jahre.',
                count($report->yearlySummaries),
            ),
            entries: $entries,
        );
    }

    /**
     * @param list<array{label: string, cents: int, count: int, formatted: string, ariaLabel: string}> $entries
     */
    private function buildChart(string $title, string $description, array $entries): SvgBarChartView
    {
        $maxRawCents = 0;
        foreach ($entries as $entry) {
            if ($entry['cents'] > $maxRawCents) {
                $maxRawCents = $entry['cents'];
            }
        }

        $hasPositiveValues = $maxRawCents > 0;
        $maxScaleCents = $this->computeNiceScaleMaxCents($maxRawCents);
        $plotHeight = self::BASELINE_Y - self::PLOT_TOP;

        $gridLines = [];
        for ($step = 0; $step <= self::GRID_STEPS; ++$step) {
            $tickCents = intdiv($maxScaleCents * $step, self::GRID_STEPS);
            $y = self::BASELINE_Y - intdiv($plotHeight * $step, self::GRID_STEPS);
            $gridLines[] = new SvgGridLine(
                y: $y,
                label: $this->formatAxisEuro($tickCents),
            );
        }

        $bars = [];
        $count = count($entries);
        if ($count > 0) {
            $plotWidth = self::PLOT_RIGHT - self::PLOT_LEFT;
            $slotWidth = intdiv($plotWidth, $count);
            $barWidth = max(12, min(64, intdiv($slotWidth * 60, 100)));
            $offsetInSlot = intdiv($slotWidth - $barWidth, 2);

            foreach ($entries as $index => $entry) {
                $slotLeft = self::PLOT_LEFT + ($index * $slotWidth);
                $x = $slotLeft + $offsetInSlot;
                $labelX = $slotLeft + intdiv($slotWidth, 2);
                $isZero = $entry['cents'] === 0;

                if ($isZero) {
                    $height = self::ZERO_BAR_HEIGHT;
                } else {
                    $scaledHeight = intdiv(($entry['cents'] * $plotHeight) + intdiv($maxScaleCents, 2), $maxScaleCents);
                    $height = max(self::MIN_POSITIVE_BAR_HEIGHT, min($plotHeight, $scaledHeight));
                }

                $y = self::BASELINE_Y - $height;

                $bars[] = new SvgBarItem(
                    label: $entry['label'],
                    valueFormatted: $entry['formatted'],
                    valueCents: $entry['cents'],
                    count: $entry['count'],
                    x: $x,
                    y: $y,
                    width: $barWidth,
                    height: $height,
                    labelX: $labelX,
                    labelY: self::LABEL_Y,
                    isZero: $isZero,
                    ariaLabel: $entry['ariaLabel'],
                );
            }
        }

        return new SvgBarChartView(
            title: $title,
            description: $description,
            viewBoxWidth: self::VIEWBOX_WIDTH,
            viewBoxHeight: self::VIEWBOX_HEIGHT,
            plotLeft: self::PLOT_LEFT,
            plotRight: self::PLOT_RIGHT,
            baselineY: self::BASELINE_Y,
            maxScaleCents: $maxScaleCents,
            gridLines: $gridLines,
            bars: $bars,
            hasPositiveValues: $hasPositiveValues,
        );
    }

    private function computeNiceScaleMaxCents(int $maxRawCents): int
    {
        if ($maxRawCents <= 0) {
            return 4000;
        }

        $rawStepCents = intdiv($maxRawCents + self::GRID_STEPS - 1, self::GRID_STEPS);
        $stepEuros = max(1, intdiv($rawStepCents + 99, 100));

        $magnitude = 1;
        while ($magnitude * 10 <= $stepEuros) {
            $magnitude *= 10;
        }

        $niceStepEuros = match (true) {
            $stepEuros <= $magnitude => $magnitude,
            $stepEuros <= $magnitude * 2 => $magnitude * 2,
            $stepEuros <= $magnitude * 5 => $magnitude * 5,
            default => $magnitude * 10,
        };

        return $niceStepEuros * 100 * self::GRID_STEPS;
    }

    private function formatAxisEuro(int $cents): string
    {
        if ($cents % 100 === 0) {
            $euros = intdiv($cents, 100);
            $euroStr = (string) $euros;
            if (strlen($euroStr) > 3) {
                $euroStr = strrev(implode('.', str_split(strrev($euroStr), 3)));
            }

            return $euroStr.' EUR';
        }

        return MoneyCents::fromCents($cents)->toEuroFormatted();
    }
}
