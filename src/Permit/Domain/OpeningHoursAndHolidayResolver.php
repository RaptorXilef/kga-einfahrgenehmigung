<?php

declare(strict_types=1);

namespace App\Permit\Domain;

use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Domain\Time\AppTimezone;

final class OpeningHoursAndHolidayResolver
{
    private readonly OpeningHoursRule $rule;

    /** @var array<int, array<string, string>> */
    private array $holidaysCache = [];

    public function __construct(
        private readonly ClockInterface $clock,
        ?OpeningHoursRule $rule = null,
    ) {
        $this->rule = $rule ?? OpeningHoursRule::berlinDefault();
    }

    /**
     * Pure Gregorian Computus (Meeus/Jones/Butcher) in UTC - zero ext-calendar dependency.
     */
    public static function computeEasterSundayUtc(int $year): \DateTimeImmutable
    {
        if ($year < 1583 || $year > 9999) {
            throw new PermitDomainException('Year must be within Gregorian calendar range 1583..9999.');
        }

        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return new \DateTimeImmutable(
            sprintf('%04d-%02d-%02d 00:00:00', $year, $month, $day),
            new \DateTimeZone('UTC'),
        );
    }

    /**
     * Returns Berlin statutory + configured custom holidays for the given year, keyed by YYYY-MM-DD.
     *
     * @return array<string, string>
     */
    public function holidaysForYear(int $year): array
    {
        if (isset($this->holidaysCache[$year])) {
            return $this->holidaysCache[$year];
        }

        $holidays = [];

        if ($this->rule->useAutoHolidays) {
            $holidays[sprintf('%04d-01-01', $year)] = 'Neujahr';
            $holidays[sprintf('%04d-03-08', $year)] = 'Internationaler Frauentag';
            $holidays[sprintf('%04d-05-01', $year)] = 'Tag der Arbeit';
            $holidays[sprintf('%04d-10-03', $year)] = 'Tag der Deutschen Einheit';
            $holidays[sprintf('%04d-12-25', $year)] = '1. Weihnachtstag';
            $holidays[sprintf('%04d-12-26', $year)] = '2. Weihnachtstag';

            $easter = self::computeEasterSundayUtc($year);
            $holidays[$easter->modify('-2 days')->format('Y-m-d')] = 'Karfreitag';
            $holidays[$easter->modify('+1 day')->format('Y-m-d')] = 'Ostermontag';
            $holidays[$easter->modify('+39 days')->format('Y-m-d')] = 'Christi Himmelfahrt';
            $holidays[$easter->modify('+50 days')->format('Y-m-d')] = 'Pfingstmontag';
        }

        foreach ($this->rule->customHolidays as $dateKey => $label) {
            if (preg_match('/^(?:0[1-9]|1[0-2])-(?:0[1-9]|[12][0-9]|3[01])$/', $dateKey) === 1) {
                $holidays[sprintf('%04d-%s', $year, $dateKey)] = $label;
            } elseif (preg_match('/^([0-9]{4})-(?:0[1-9]|1[0-2])-(?:0[1-9]|[12][0-9]|3[01])$/', $dateKey, $matches) === 1) {
                if ((int) $matches[1] === $year) {
                    $holidays[$dateKey] = $label;
                }
            }
        }

        ksort($holidays);
        $this->holidaysCache[$year] = $holidays;

        return $holidays;
    }

    public function isHoliday(\DateTimeImmutable $date): bool
    {
        return $this->holidayName($date) !== null;
    }

    public function holidayName(\DateTimeImmutable $date): ?string
    {
        $local = $date->setTimezone(AppTimezone::default());
        $year = (int) $local->format('Y');
        $key = $local->format('Y-m-d');

        return $this->holidaysForYear($year)[$key] ?? null;
    }

    public function seasonForDate(\DateTimeImmutable $date): SeasonSchedule
    {
        $local = $date->setTimezone(AppTimezone::default());
        $monthDay = $local->format('m-d');

        foreach ($this->rule->seasons as $season) {
            if ($season->matchesMonthDay($monthDay)) {
                return $season;
            }
        }

        return $this->rule->seasons[0];
    }

    /**
     * @return list<TimeSlot>
     */
    public function slotsForDate(\DateTimeImmutable $date): array
    {
        if ($this->isHoliday($date)) {
            return [];
        }

        $local = $date->setTimezone(AppTimezone::default());
        $isoWeekday = (int) $local->format('N');

        return $this->seasonForDate($local)->slotsForIsoWeekday($isoWeekday);
    }

    public function isRestrictedDay(\DateTimeImmutable $date): bool
    {
        return $this->slotsForDate($date) === [];
    }

    public function isEntryAllowedAt(?\DateTimeImmutable $at = null): bool
    {
        $local = ($at ?? $this->clock->now())->setTimezone(AppTimezone::default());
        $slots = $this->slotsForDate($local);
        if ($slots === []) {
            return false;
        }

        $hhmm = $local->format('H:i');
        foreach ($slots as $slot) {
            if ($slot->contains($hhmm)) {
                return true;
            }
        }

        return false;
    }

    public function isQuietHoursAt(?\DateTimeImmutable $at = null): bool
    {
        $local = ($at ?? $this->clock->now())->setTimezone(AppTimezone::default());
        $slots = $this->slotsForDate($local);
        $slotCount = count($slots);
        if ($slotCount < 2) {
            return false;
        }

        $hhmm = $local->format('H:i');
        for ($i = 0; $i < $slotCount - 1; ++$i) {
            if ($hhmm > $slots[$i]->end && $hhmm < $slots[$i + 1]->start) {
                return true;
            }
        }

        return false;
    }

    public function nextAvailableSlot(?\DateTimeImmutable $from = null, int $maxDaysAhead = 14): ?\DateTimeImmutable
    {
        if ($maxDaysAhead < 0) {
            throw new PermitDomainException('maxDaysAhead must not be negative.');
        }

        $tz = AppTimezone::default();
        $localNow = ($from ?? $this->clock->now())->setTimezone($tz);
        $baseMidnight = $localNow->setTime(0, 0, 0);

        for ($offset = 0; $offset <= $maxDaysAhead; ++$offset) {
            $day = $baseMidnight->modify(sprintf('+%d days', $offset));
            $slots = $this->slotsForDate($day);
            if ($slots === []) {
                continue;
            }

            $dayPrefix = $day->format('Y-m-d');
            foreach ($slots as $slot) {
                $slotStart = new \DateTimeImmutable(sprintf('%s %s:00', $dayPrefix, $slot->start), $tz);
                if ($slotStart > $localNow) {
                    return $slotStart;
                }
            }
        }

        return null;
    }

    /**
     * @return list<OpeningHoursPeriodBlock>
     */
    public function openingHoursForDateRange(\DateTimeImmutable $from, \DateTimeImmutable $until): array
    {
        $tz = AppTimezone::default();
        $start = $from->setTimezone($tz)->setTime(0, 0, 0);
        $end = $until->setTimezone($tz)->setTime(0, 0, 0);
        if ($end < $start) {
            return [];
        }

        $blocks = [];
        $currentSeason = $this->seasonForDate($start);
        $blockStart = $start;
        $cursor = $start;

        while ($cursor < $end) {
            $nextDay = $cursor->modify('+1 day');
            $nextSeason = $this->seasonForDate($nextDay);
            if ($nextSeason->name !== $currentSeason->name) {
                $blocks[] = new OpeningHoursPeriodBlock(
                    seasonName: $currentSeason->name,
                    from: $blockStart,
                    until: $cursor,
                    slotsByIsoWeekday: $currentSeason->slotsByIsoWeekday,
                );
                $currentSeason = $nextSeason;
                $blockStart = $nextDay;
            }
            $cursor = $nextDay;
        }

        $blocks[] = new OpeningHoursPeriodBlock(
            seasonName: $currentSeason->name,
            from: $blockStart,
            until: $end,
            slotsByIsoWeekday: $currentSeason->slotsByIsoWeekday,
        );

        return $blocks;
    }

    /**
     * @return list<HolidayEntry>
     */
    public function holidaysInRange(\DateTimeImmutable $from, \DateTimeImmutable $until): array
    {
        $tz = AppTimezone::default();
        $start = $from->setTimezone($tz)->setTime(0, 0, 0);
        $end = $until->setTimezone($tz)->setTime(0, 0, 0);
        if ($end < $start) {
            return [];
        }

        $startKey = $start->format('Y-m-d');
        $endKey = $end->format('Y-m-d');
        $startYear = (int) $start->format('Y');
        $endYear = (int) $end->format('Y');

        $entries = [];
        for ($year = $startYear; $year <= $endYear; ++$year) {
            foreach ($this->holidaysForYear($year) as $dateKey => $name) {
                if ($dateKey >= $startKey && $dateKey <= $endKey) {
                    $entries[] = new HolidayEntry(
                        date: new \DateTimeImmutable($dateKey.' 00:00:00', $tz),
                        name: $name,
                    );
                }
            }
        }

        return $entries;
    }
}
