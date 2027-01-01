<?php

declare(strict_types=1);

namespace App\Tests\Unit\Permit\Domain;

use App\Permit\Domain\OpeningHoursAndHolidayResolver;
use App\Permit\Domain\OpeningHoursRule;
use App\Permit\Domain\PermitDomainException;
use App\Permit\Domain\SeasonSchedule;
use App\Permit\Domain\TimeSlot;
use App\SharedKernel\Domain\Time\AppTimezone;
use App\Tests\Support\MutableClock;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OpeningHoursAndHolidayResolverTest extends TestCase
{
    protected function tearDown(): void
    {
        (new MutableClock())->reset();
        parent::tearDown();
    }

    /**
     * @return iterable<string, array{int, string, string, string, string, string}>
     */
    public static function easterYearsProvider(): iterable
    {
        yield '1583 Gregorian start' => [1583, '1583-04-10', '1583-04-08', '1583-04-11', '1583-05-19', '1583-05-30'];
        yield '1600 century leap' => [1600, '1600-04-02', '1600-03-31', '1600-04-03', '1600-05-11', '1600-05-22'];
        yield '1900 non-leap century' => [1900, '1900-04-15', '1900-04-13', '1900-04-16', '1900-05-24', '1900-06-04'];
        yield '1954 m-eq-1 edge' => [1954, '1954-04-18', '1954-04-16', '1954-04-19', '1954-05-27', '1954-06-07'];
        yield '1981 m-eq-1 edge' => [1981, '1981-04-19', '1981-04-17', '1981-04-20', '1981-05-28', '1981-06-08'];
        yield '2000 century leap' => [2000, '2000-04-23', '2000-04-21', '2000-04-24', '2000-06-01', '2000-06-12'];
        yield '2024 leap year' => [2024, '2024-03-31', '2024-03-29', '2024-04-01', '2024-05-09', '2024-05-20'];
        yield '2025' => [2025, '2025-04-20', '2025-04-18', '2025-04-21', '2025-05-29', '2025-06-09'];
        yield '2026' => [2026, '2026-04-05', '2026-04-03', '2026-04-06', '2026-05-14', '2026-05-25'];
        yield '2027' => [2027, '2027-03-28', '2027-03-26', '2027-03-29', '2027-05-06', '2027-05-17'];
        yield '2028 leap year' => [2028, '2028-04-16', '2028-04-14', '2028-04-17', '2028-05-25', '2028-06-05'];
        yield '2049 m-correction' => [2049, '2049-04-18', '2049-04-16', '2049-04-19', '2049-05-27', '2049-06-07'];
        yield '2100 future century' => [2100, '2100-03-28', '2100-03-26', '2100-03-29', '2100-05-06', '2100-05-17'];
        yield '2400 leap century' => [2400, '2400-04-16', '2400-04-14', '2400-04-17', '2400-05-25', '2400-06-05'];
        yield '2200 century' => [2200, '2200-04-06', '2200-04-04', '2200-04-07', '2200-05-15', '2200-05-26'];
        yield '9999 Gregorian max' => [9999, '9999-03-28', '9999-03-26', '9999-03-29', '9999-05-06', '9999-05-17'];
    }

    #[DataProvider('easterYearsProvider')]
    public function testPureGregorianComputusAndMovableBerlinHolidays(
        int $year,
        string $expectedEaster,
        string $expectedGoodFriday,
        string $expectedEasterMonday,
        string $expectedAscension,
        string $expectedPentecostMonday,
    ): void {
        $easter = OpeningHoursAndHolidayResolver::computeEasterSundayUtc($year);
        self::assertSame($expectedEaster, $easter->format('Y-m-d'));
        self::assertSame('UTC', $easter->getTimezone()->getName());

        $clock = new MutableClock();
        $clock->setNow(new \DateTimeImmutable('2026-07-01T10:00:00+02:00'));
        $resolver = new OpeningHoursAndHolidayResolver($clock);
        $holidays = $resolver->holidaysForYear($year);

        self::assertSame('Neujahr', $holidays[sprintf('%04d-01-01', $year)]);
        self::assertSame('Internationaler Frauentag', $holidays[sprintf('%04d-03-08', $year)]);
        self::assertSame('Tag der Arbeit', $holidays[sprintf('%04d-05-01', $year)]);
        self::assertSame('Tag der Deutschen Einheit', $holidays[sprintf('%04d-10-03', $year)]);
        self::assertSame('Heiligabend', $holidays[sprintf('%04d-12-24', $year)]);
        self::assertSame('1. Weihnachtstag', $holidays[sprintf('%04d-12-25', $year)]);
        self::assertSame('2. Weihnachtstag', $holidays[sprintf('%04d-12-26', $year)]);

        self::assertSame('Karfreitag', $holidays[$expectedGoodFriday]);
        self::assertSame('Ostermontag', $holidays[$expectedEasterMonday]);
        self::assertSame('Christi Himmelfahrt', $holidays[$expectedAscension]);
        self::assertSame('Pfingstmontag', $holidays[$expectedPentecostMonday]);

        // Second call uses cache cleanly
        self::assertSame($holidays, $resolver->holidaysForYear($year));
    }

    public function testSummerQuietHoursAndBoundaryMinutes(): void
    {
        $tz = AppTimezone::default();
        $clock = new MutableClock();
        $clock->setNow(new \DateTimeImmutable('2026-07-15 10:00:00', $tz)); // Wednesday in summer
        $resolver = new OpeningHoursAndHolidayResolver($clock);

        self::assertFalse($resolver->isEntryAllowedAt(new \DateTimeImmutable('2026-07-15 06:59:00', $tz)));
        self::assertFalse($resolver->isQuietHoursAt(new \DateTimeImmutable('2026-07-15 06:59:00', $tz)));

        self::assertTrue($resolver->isEntryAllowedAt(new \DateTimeImmutable('2026-07-15 07:00:00', $tz)));
        self::assertTrue($resolver->isEntryAllowedAt(new \DateTimeImmutable('2026-07-15 13:00:00', $tz)));
        self::assertFalse($resolver->isQuietHoursAt(new \DateTimeImmutable('2026-07-15 13:00:00', $tz)));

        // Quiet hours 13:01..14:59
        self::assertFalse($resolver->isEntryAllowedAt(new \DateTimeImmutable('2026-07-15 13:01:00', $tz)));
        self::assertTrue($resolver->isQuietHoursAt(new \DateTimeImmutable('2026-07-15 13:01:00', $tz)));
        self::assertFalse($resolver->isEntryAllowedAt(new \DateTimeImmutable('2026-07-15 14:59:00', $tz)));
        self::assertTrue($resolver->isQuietHoursAt(new \DateTimeImmutable('2026-07-15 14:59:00', $tz)));

        // Afternoon window 15:00..20:00
        self::assertTrue($resolver->isEntryAllowedAt(new \DateTimeImmutable('2026-07-15 15:00:00', $tz)));
        self::assertFalse($resolver->isQuietHoursAt(new \DateTimeImmutable('2026-07-15 15:00:00', $tz)));
        self::assertTrue($resolver->isEntryAllowedAt(new \DateTimeImmutable('2026-07-15 20:00:00', $tz)));
        self::assertFalse($resolver->isEntryAllowedAt(new \DateTimeImmutable('2026-07-15 20:01:00', $tz)));
        self::assertFalse($resolver->isQuietHoursAt(new \DateTimeImmutable('2026-07-15 20:01:00', $tz)));

        // Uses injected clock when $at is omitted
        self::assertTrue($resolver->isEntryAllowedAt());
        $clock->setNow(new \DateTimeImmutable('2026-07-15 13:30:00', $tz));
        self::assertTrue($resolver->isQuietHoursAt());
        self::assertFalse($resolver->isEntryAllowedAt());
    }

    public function testSeasonBoundariesSummerToWinterAndWinterToSummer(): void
    {
        $tz = AppTimezone::default();
        $clock = new MutableClock();
        $clock->setNow(new \DateTimeImmutable('2026-09-30 14:00:00', $tz));
        $resolver = new OpeningHoursAndHolidayResolver($clock);

        // Sep 30 (Summer): 14:00 is quiet hours -> blocked
        self::assertFalse($resolver->isEntryAllowedAt(new \DateTimeImmutable('2026-09-30 14:00:00', $tz)));
        self::assertTrue($resolver->isQuietHoursAt(new \DateTimeImmutable('2026-09-30 14:00:00', $tz)));

        // Oct 1 (Winter): continuous 07:00-20:00 -> 14:00 allowed, no quiet hours
        self::assertTrue($resolver->isEntryAllowedAt(new \DateTimeImmutable('2026-10-01 14:00:00', $tz)));
        self::assertFalse($resolver->isQuietHoursAt(new \DateTimeImmutable('2026-10-01 14:00:00', $tz)));

        // Mar 31 (Winter, year-wrapped): 14:00 allowed
        self::assertTrue($resolver->isEntryAllowedAt(new \DateTimeImmutable('2027-03-31 14:00:00', $tz)));
        self::assertFalse($resolver->isQuietHoursAt(new \DateTimeImmutable('2027-03-31 14:00:00', $tz)));

        // Apr 1 (Summer): 14:00 quiet hours -> blocked
        self::assertFalse($resolver->isEntryAllowedAt(new \DateTimeImmutable('2027-04-01 14:00:00', $tz)));
        self::assertTrue($resolver->isQuietHoursAt(new \DateTimeImmutable('2027-04-01 14:00:00', $tz)));

        // Sundays closed in both seasons
        self::assertTrue($resolver->isRestrictedDay(new \DateTimeImmutable('2026-07-19 10:00:00', $tz)));
        self::assertTrue($resolver->isRestrictedDay(new \DateTimeImmutable('2026-11-15 10:00:00', $tz)));
        self::assertFalse($resolver->isEntryAllowedAt(new \DateTimeImmutable('2026-11-15 10:00:00', $tz)));
        self::assertFalse($resolver->isQuietHoursAt(new \DateTimeImmutable('2026-11-15 14:00:00', $tz)));

        // Every ISO weekday 1..6 is open in summer and winter, ISO weekday 7 is closed
        for ($d = 13; $d <= 18; ++$d) {
            $summerDay = new \DateTimeImmutable(sprintf('2026-07-%02d 10:00:00', $d), $tz);
            self::assertTrue($resolver->isEntryAllowedAt($summerDay));
            self::assertCount(2, $resolver->slotsForDate($summerDay));
        }
        self::assertSame([], $resolver->slotsForDate(new \DateTimeImmutable('2026-07-19 10:00:00', $tz)));

        for ($d = 9; $d <= 14; ++$d) {
            $winterDay = new \DateTimeImmutable(sprintf('2026-11-%02d 14:00:00', $d), $tz);
            self::assertTrue($resolver->isEntryAllowedAt($winterDay));
            self::assertCount(1, $resolver->slotsForDate($winterDay));
        }
        self::assertSame([], $resolver->slotsForDate(new \DateTimeImmutable('2026-11-15 14:00:00', $tz)));

        // Explicit isHoliday and seasonForDate calls
        self::assertTrue($resolver->isHoliday(new \DateTimeImmutable('2026-10-03 10:00:00', $tz)));
        self::assertFalse($resolver->isHoliday(new \DateTimeImmutable('2026-10-02 10:00:00', $tz)));
        self::assertStringContainsString('Sommerzeit', $resolver->seasonForDate(new \DateTimeImmutable('2026-07-15', $tz))->name);
        self::assertStringContainsString('Winterzeit', $resolver->seasonForDate(new \DateTimeImmutable('2026-11-15', $tz))->name);
    }

    public function testNextAvailableSlotCrossesQuietHoursWeekendsHolidaysDstAndYearEnd(): void
    {
        $tz = AppTimezone::default();
        $clock = new MutableClock();
        $clock->setNow(new \DateTimeImmutable('2026-07-15 13:30:00', $tz));
        $resolver = new OpeningHoursAndHolidayResolver($clock);

        // Quiet hours on summer Wednesday -> 15:00 same day
        $sameDayAfternoon = $resolver->nextAvailableSlot(new \DateTimeImmutable('2026-07-15 13:30:00', $tz));
        self::assertNotNull($sameDayAfternoon);
        self::assertSame('2026-07-15 15:00:00 +02:00', $sameDayAfternoon->format('Y-m-d H:i:s P'));

        // Year-end: Thu 2026-12-31 20:30 -> skips Fri 2027-01-01 (Neujahr) -> Sat 2027-01-02 07:00 CET
        $yearEndNext = $resolver->nextAvailableSlot(new \DateTimeImmutable('2026-12-31 20:30:00', $tz));
        self::assertNotNull($yearEndNext);
        self::assertSame('2027-01-02 07:00:00 +01:00', $yearEndNext->format('Y-m-d H:i:s P'));

        // DST spring-forward + Easter weekend: Sat 2027-03-27 20:30 CET -> skips Sun 2027-03-28 (Sun + DST switch) and Mon 2027-03-29 (Ostermontag) -> Tue 2027-03-30 07:00 CEST (+02:00)
        $dstEasterNext = $resolver->nextAvailableSlot(new \DateTimeImmutable('2027-03-27 20:30:00', $tz));
        self::assertNotNull($dstEasterNext);
        self::assertSame('2027-03-30 07:00:00 +02:00', $dstEasterNext->format('Y-m-d H:i:s P'));

        // Zero lookahead on Sunday returns null
        self::assertNull($resolver->nextAvailableSlot(new \DateTimeImmutable('2026-07-19 10:00:00', $tz), 0));

        // Exact slot start time MUST return strictly later slot (not itself)
        $atMorningStart = $resolver->nextAvailableSlot(new \DateTimeImmutable('2026-07-15 07:00:00', $tz));
        self::assertNotNull($atMorningStart);
        self::assertSame('2026-07-15 15:00:00 +02:00', $atMorningStart->format('Y-m-d H:i:s P'));

        // Exact afternoon start -> next day morning
        $atAfternoonStart = $resolver->nextAvailableSlot(new \DateTimeImmutable('2026-07-15 15:00:00', $tz));
        self::assertNotNull($atAfternoonStart);
        self::assertSame('2026-07-16 07:00:00 +02:00', $atAfternoonStart->format('Y-m-d H:i:s P'));

        // Early morning before first slot (must return today 07:00, not yesterday!)
        $earlyMorning = $resolver->nextAvailableSlot(new \DateTimeImmutable('2026-07-15 00:00:30', $tz));
        self::assertNotNull($earlyMorning);
        self::assertSame('2026-07-15 07:00:00 +02:00', $earlyMorning->format('Y-m-d H:i:s P'));

        // Default maxDaysAhead (14): all days 0..13 closed, day 14 open -> must find day 14
        $closedHolidays = [];
        for ($d = 0; $d < 14; ++$d) {
            $closedHolidays[(new \DateTimeImmutable('2026-07-01', $tz))->modify(sprintf('+%d days', $d))->format('Y-m-d')] = 'Sperre';
        }
        $horizonResolver = new OpeningHoursAndHolidayResolver($clock, OpeningHoursRule::berlinDefault($closedHolidays));
        $day14Slot = $horizonResolver->nextAvailableSlot(new \DateTimeImmutable('2026-07-01 10:00:00', $tz));
        self::assertNotNull($day14Slot);
        self::assertSame('2026-07-15 07:00:00 +02:00', $day14Slot->format('Y-m-d H:i:s P'));

        // If day 14 is also closed, default horizon returns null
        $closedHolidays['2026-07-15'] = 'Sperre';
        $horizonResolver15 = new OpeningHoursAndHolidayResolver($clock, OpeningHoursRule::berlinDefault($closedHolidays));
        self::assertNull($horizonResolver15->nextAvailableSlot(new \DateTimeImmutable('2026-07-01 10:00:00', $tz)));
    }

    public function testOpeningHoursForDateRangeSplitsAtSeasonChangeAndListsHolidaysInRange(): void
    {
        $tz = AppTimezone::default();
        $clock = new MutableClock();
        $clock->setNow(new \DateTimeImmutable('2026-09-25 10:00:00', $tz));
        $resolver = new OpeningHoursAndHolidayResolver(
            $clock,
            OpeningHoursRule::berlinDefault([
                '12-24' => 'Heiligabend',
                '2026-10-02' => 'Vereinstag',
            ]),
        );

        $blocks = $resolver->openingHoursForDateRange(
            new \DateTimeImmutable('2026-09-29', $tz),
            new \DateTimeImmutable('2026-10-04', $tz),
        );
        self::assertCount(2, $blocks);
        self::assertStringContainsString('Sommerzeit', $blocks[0]->seasonName);
        self::assertCount(2, $blocks[0]->slotsByIsoWeekday[1]);
        self::assertSame('2026-09-29', $blocks[0]->from->format('Y-m-d'));
        self::assertSame('2026-09-30', $blocks[0]->until->format('Y-m-d'));
        self::assertStringContainsString('Winterzeit', $blocks[1]->seasonName);
        self::assertCount(1, $blocks[1]->slotsByIsoWeekday[1]);
        self::assertSame('2026-10-01', $blocks[1]->from->format('Y-m-d'));
        self::assertSame('2026-10-04', $blocks[1]->until->format('Y-m-d'));

        $holidays = $resolver->holidaysInRange(
            new \DateTimeImmutable('2026-09-29', $tz),
            new \DateTimeImmutable('2026-10-04', $tz),
        );
        self::assertCount(2, $holidays);
        self::assertSame('2026-10-02', $holidays[0]->date->format('Y-m-d'));
        self::assertSame('Vereinstag', $holidays[0]->name);
        self::assertSame('2026-10-03', $holidays[1]->date->format('Y-m-d'));
        self::assertSame('Tag der Deutschen Einheit', $holidays[1]->name);

        // Reversed range returns empty arrays
        self::assertSame([], $resolver->openingHoursForDateRange(
            new \DateTimeImmutable('2026-10-05', $tz),
            new \DateTimeImmutable('2026-10-04', $tz),
        ));
        self::assertSame([], $resolver->holidaysInRange(
            new \DateTimeImmutable('2026-10-05', $tz),
            new \DateTimeImmutable('2026-10-04', $tz),
        ));

        // Same-day range with non-zero times MUST normalize to 00:00:00 and include exact boundary
        $singleDayBlocks = $resolver->openingHoursForDateRange(
            new \DateTimeImmutable('2026-10-03 23:59:59', $tz),
            new \DateTimeImmutable('2026-10-03 00:00:00', $tz),
        );
        self::assertCount(1, $singleDayBlocks);
        self::assertSame('2026-10-03 00:00:00', $singleDayBlocks[0]->from->format('Y-m-d H:i:s'));
        self::assertSame('2026-10-03 00:00:00', $singleDayBlocks[0]->until->format('Y-m-d H:i:s'));

        $singleDayHolidays = $resolver->holidaysInRange(
            new \DateTimeImmutable('2026-10-03 23:59:59', $tz),
            new \DateTimeImmutable('2026-10-03 00:00:00', $tz),
        );
        self::assertCount(1, $singleDayHolidays);
        self::assertSame('2026-10-03 00:00:00', $singleDayHolidays[0]->date->format('Y-m-d H:i:s'));

        // Exact start and end holiday boundaries
        $boundaryHolidays = $resolver->holidaysInRange(
            new \DateTimeImmutable('2026-10-02', $tz),
            new \DateTimeImmutable('2026-10-03', $tz),
        );
        self::assertCount(2, $boundaryHolidays);

        // Invalid custom holiday keys (leading/trailing chars, different year) must be ignored
        $customGuardResolver = new OpeningHoursAndHolidayResolver(
            $clock,
            new OpeningHoursRule(
                seasons: OpeningHoursRule::berlinDefault()->seasons,
                useAutoHolidays: false,
                customHolidays: [
                    '05-01x' => 'BadTrailingMonthDay',
                    'x2026-05-02' => 'BadLeadingFull',
                    '2026-05-03x' => 'BadTrailingFull',
                    '2025-05-04' => 'WrongYear',
                    '2026-05-05' => 'ValidCustom',
                ],
            ),
        );
        self::assertSame(['2026-05-05' => 'ValidCustom'], $customGuardResolver->holidaysForYear(2026));
    }

    public function testValidationGuardsForComputusTimeSlotSeasonAndRule(): void
    {
        $slot = new TimeSlot('07:00', '13:00');
        self::assertSame('07:00 - 13:00 Uhr', $slot->toDisplay());

        try {
            OpeningHoursAndHolidayResolver::computeEasterSundayUtc(1582);
            self::fail('Expected PermitDomainException for pre-Gregorian year.');
        } catch (PermitDomainException $e) {
            self::assertStringContainsString('1583', $e->getMessage());
        }

        try {
            OpeningHoursAndHolidayResolver::computeEasterSundayUtc(10000);
            self::fail('Expected PermitDomainException for year > 9999.');
        } catch (PermitDomainException $e) {
            self::assertStringContainsString('9999', $e->getMessage());
        }

        try {
            new TimeSlot('25:00', '13:00');
            self::fail('Expected PermitDomainException for invalid TimeSlot start.');
        } catch (PermitDomainException $e) {
            self::assertStringContainsString('HH:MM', $e->getMessage());
        }

        try {
            new TimeSlot('07:00', '25:00');
            self::fail('Expected PermitDomainException for invalid TimeSlot end.');
        } catch (PermitDomainException $e) {
            self::assertStringContainsString('HH:MM', $e->getMessage());
        }

        $singleDaySeason = new SeasonSchedule('Single', '06-15', '06-15', []);
        self::assertTrue($singleDaySeason->matchesMonthDay('06-15'));
        self::assertFalse($singleDaySeason->matchesMonthDay('06-14'));
        self::assertFalse($singleDaySeason->matchesMonthDay('06-16'));

        $wrappingSeason = new SeasonSchedule('Wrap', '10-01', '03-31', []);
        self::assertTrue($wrappingSeason->matchesMonthDay('10-01'));
        self::assertTrue($wrappingSeason->matchesMonthDay('03-31'));
        self::assertFalse($wrappingSeason->matchesMonthDay('06-15'));

        try {
            new TimeSlot('13:00', '13:00');
            self::fail('Expected PermitDomainException for equal TimeSlot boundaries.');
        } catch (PermitDomainException) {
            self::addToAssertionCount(1);
        }

        try {
            new SeasonSchedule('Bad', '13-01', '12-31', []);
            self::fail('Expected PermitDomainException for invalid season month.');
        } catch (PermitDomainException) {
            self::addToAssertionCount(1);
        }

        try {
            new OpeningHoursRule([]);
            self::fail('Expected PermitDomainException for empty seasons list.');
        } catch (PermitDomainException) {
            self::addToAssertionCount(1);
        }

        $clock = new MutableClock();
        $clock->setNow(new \DateTimeImmutable('2026-07-15T10:00:00+02:00'));
        $resolver = new OpeningHoursAndHolidayResolver($clock);
        try {
            $resolver->nextAvailableSlot(null, -1);
            self::fail('Expected PermitDomainException for negative maxDaysAhead.');
        } catch (PermitDomainException) {
            self::addToAssertionCount(1);
        }
    }
}
