<?php

declare(strict_types=1);

namespace App\Permit\Domain;

final readonly class OpeningHoursPeriodBlock
{
    /**
     * @param array<int, list<TimeSlot>> $slotsByIsoWeekday
     */
    public function __construct(
        public string $seasonName,
        public \DateTimeImmutable $from,
        public \DateTimeImmutable $until,
        public array $slotsByIsoWeekday,
    ) {
    }
}
