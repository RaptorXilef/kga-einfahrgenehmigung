<?php

declare(strict_types=1);

namespace App\Permit\Domain;

final readonly class SeasonSchedule
{
    private const string MONTH_DAY_PATTERN = '/^(?:0[1-9]|1[0-2])-(?:0[1-9]|[12][0-9]|3[01])$/';

    /**
     * @param array<int, list<TimeSlot>> $slotsByIsoWeekday ISO weekday 1 (Mon) .. 7 (Sun)
     */
    public function __construct(
        public string $name,
        public string $startMonthDay,
        public string $endMonthDay,
        public array $slotsByIsoWeekday,
    ) {
        if (
            preg_match(self::MONTH_DAY_PATTERN, $this->startMonthDay) !== 1
            || preg_match(self::MONTH_DAY_PATTERN, $this->endMonthDay) !== 1
        ) {
            throw new PermitDomainException('Season boundaries must use MM-DD format.');
        }
    }

    public function matchesMonthDay(string $monthDay): bool
    {
        if ($this->startMonthDay <= $this->endMonthDay) {
            return $monthDay >= $this->startMonthDay && $monthDay <= $this->endMonthDay;
        }

        // Year-wrapping season (e.g. 10-01 .. 03-31)
        return $monthDay >= $this->startMonthDay || $monthDay <= $this->endMonthDay;
    }

    /**
     * @return list<TimeSlot>
     */
    public function slotsForIsoWeekday(int $isoWeekday): array
    {
        return $this->slotsByIsoWeekday[$isoWeekday] ?? [];
    }
}
