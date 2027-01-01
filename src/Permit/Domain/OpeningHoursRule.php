<?php

declare(strict_types=1);

namespace App\Permit\Domain;

final readonly class OpeningHoursRule
{
    /**
     * @param list<SeasonSchedule>  $seasons
     * @param array<string, string> $customHolidays Map of 'MM-DD' or 'YYYY-MM-DD' => German holiday label
     */
    public function __construct(
        public array $seasons,
        public bool $useAutoHolidays = true,
        public array $customHolidays = [],
    ) {
        if ($this->seasons === []) {
            throw new PermitDomainException('OpeningHoursRule requires at least one season schedule.');
        }
    }

    /**
     * @param array<string, string> $customHolidays
     */
    public static function berlinDefault(array $customHolidays = ['12-24' => 'Heiligabend']): self
    {
        $summerWeekdaySlots = [
            new TimeSlot('07:00', '13:00'),
            new TimeSlot('15:00', '20:00'),
        ];

        $winterWeekdaySlots = [
            new TimeSlot('07:00', '20:00'),
        ];

        $summer = new SeasonSchedule(
            name: 'Sommerzeit (01.04. - 30.09.)',
            startMonthDay: '04-01',
            endMonthDay: '09-30',
            slotsByIsoWeekday: [
                1 => $summerWeekdaySlots,
                2 => $summerWeekdaySlots,
                3 => $summerWeekdaySlots,
                4 => $summerWeekdaySlots,
                5 => $summerWeekdaySlots,
                6 => $summerWeekdaySlots,
                7 => [],
            ],
        );

        $winter = new SeasonSchedule(
            name: 'Winterzeit (01.10. - 31.03.)',
            startMonthDay: '10-01',
            endMonthDay: '03-31',
            slotsByIsoWeekday: [
                1 => $winterWeekdaySlots,
                2 => $winterWeekdaySlots,
                3 => $winterWeekdaySlots,
                4 => $winterWeekdaySlots,
                5 => $winterWeekdaySlots,
                6 => $winterWeekdaySlots,
                7 => [],
            ],
        );

        return new self(
            seasons: [$summer, $winter],
            useAutoHolidays: true,
            customHolidays: $customHolidays,
        );
    }
}
