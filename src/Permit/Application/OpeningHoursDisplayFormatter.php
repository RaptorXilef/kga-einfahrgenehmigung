<?php

declare(strict_types=1);

namespace App\Permit\Application;

use App\Permit\Domain\HolidayEntry;
use App\Permit\Domain\OpeningHoursPeriodBlock;
use App\Permit\Domain\TimeSlot;

final readonly class OpeningHoursDisplayFormatter
{
    /**
     * @param list<OpeningHoursPeriodBlock> $blocks
     *
     * @return list<string>
     */
    public function formatBlocks(array $blocks): array
    {
        $lines = [];

        foreach ($blocks as $block) {
            $rangeLabel = $block->from->format('Y-m-d') === $block->until->format('Y-m-d')
                ? $block->from->format('d.m.Y')
                : sprintf('%s - %s', $block->from->format('d.m.Y'), $block->until->format('d.m.Y'));

            $weekdaySlots = $block->slotsByIsoWeekday[1] ?? [];
            $sundaySlots = $block->slotsByIsoWeekday[7] ?? [];

            $slotSummary = $this->formatSlots($weekdaySlots);
            $quietSummary = $this->formatQuietGap($weekdaySlots);
            $sundaySummary = $sundaySlots === [] ? 'So und Feiertage geschlossen' : 'So '.$this->formatSlots($sundaySlots);

            $line = sprintf('%s (%s): Mo-Sa %s', $block->seasonName, $rangeLabel, $slotSummary);
            if ($quietSummary !== null) {
                $line .= sprintf(' (Mittagsruhe %s)', $quietSummary);
            }
            $line .= '; '.$sundaySummary;

            $lines[] = $line;
        }

        return $lines;
    }

    /**
     * @param list<HolidayEntry> $holidays
     *
     * @return list<string>
     */
    public function formatHolidays(array $holidays): array
    {
        $lines = [];
        foreach ($holidays as $holiday) {
            $lines[] = sprintf('%s (%s)', $holiday->date->format('d.m.Y'), $holiday->name);
        }

        return $lines;
    }

    /**
     * @param list<TimeSlot> $slots
     */
    private function formatSlots(array $slots): string
    {
        if ($slots === []) {
            return 'geschlossen';
        }

        $parts = [];
        foreach ($slots as $slot) {
            $parts[] = $slot->toDisplay();
        }

        return implode(', ', $parts);
    }

    /**
     * @param list<TimeSlot> $slots
     */
    private function formatQuietGap(array $slots): ?string
    {
        if (count($slots) < 2) {
            return null;
        }

        return sprintf('%s - %s Uhr', $slots[0]->end, $slots[1]->start);
    }
}
