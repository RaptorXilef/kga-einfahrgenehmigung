<?php

declare(strict_types=1);

namespace App\Tests\Unit\Permit\Domain;

use App\Permit\Domain\PermitDomainException;
use App\Permit\Domain\PermitFinancialCalculator;
use App\Permit\Domain\PermitPaymentStatus;
use App\Permit\Domain\PermitPricingConfig;
use App\Permit\Domain\PermitTemplateCatalog;
use App\Permit\Domain\VehicleType;
use App\SharedKernel\Domain\MoneyCents;
use App\SharedKernel\Domain\PermitCode;
use App\SharedKernel\Domain\Time\AppTimezone;
use App\Tests\Support\MutableClock;
use PHPUnit\Framework\TestCase;

final class PermitFinancialCalculatorTest extends TestCase
{
    protected function tearDown(): void
    {
        (new MutableClock())->reset();
        parent::tearDown();
    }

    public function testBasePriceDiscountClampingAndInitialPaymentStatus(): void
    {
        $catalog = new PermitTemplateCatalog();
        $clock = new MutableClock();
        $clock->setNow(new \DateTimeImmutable('2026-07-01T10:00:00+02:00'));
        $calculator = new PermitFinancialCalculator($clock);

        $pkw7 = $calculator->basePrice($catalog->get('std_7'), VehicleType::PKW);
        $lkw30 = $calculator->basePrice($catalog->get('std_30'), VehicleType::LKW);
        self::assertSame(300, $pkw7->cents());
        self::assertSame(2500, $lkw30->cents());

        // Fixed discount clamped >= 0
        self::assertSame(1, $calculator->applyDiscount($pkw7, MoneyCents::fromCents(299))->cents());
        self::assertSame(200, $calculator->applyDiscount($pkw7, MoneyCents::fromCents(100))->cents());
        self::assertSame(0, $calculator->applyDiscount($pkw7, MoneyCents::fromCents(300))->cents());
        self::assertSame(0, $calculator->applyDiscount($pkw7, MoneyCents::fromCents(999))->cents());

        // Percent discount delegates to integer MoneyCents
        self::assertSame(150, $calculator->applyPercentDiscount($pkw7, 50)->cents());
        self::assertSame(0, $calculator->applyPercentDiscount($pkw7, 100)->cents());

        self::assertSame(PermitPaymentStatus::UNPAID, $calculator->initialPaymentStatus($pkw7));
        self::assertSame(PermitPaymentStatus::FREE, $calculator->initialPaymentStatus(MoneyCents::zero()));
    }

    public function testDueDateMaxRuleAndBerlinEndOfDay(): void
    {
        $tz = AppTimezone::default();
        $clock = new MutableClock();
        $clock->setNow(new \DateTimeImmutable('2026-07-01 10:00:00', $tz));
        $calculator = new PermitFinancialCalculator($clock);

        // Near-term permit: created 2026-07-01, validFrom 2026-07-05
        // fallback = 2026-07-15 23:59:59, dynamic = 2026-07-04 23:59:59 -> fallback wins
        $dueNear = $calculator->calculateDueDate(
            new \DateTimeImmutable('2026-07-01 09:15:00', $tz),
            new \DateTimeImmutable('2026-07-05 00:00:00', $tz),
        );
        self::assertSame('2026-07-15 23:59:59', $dueNear->format('Y-m-d H:i:s'));
        self::assertSame('Europe/Berlin', $dueNear->getTimezone()->getName());

        // Far-future permit: created 2026-07-01, validFrom 2026-08-20
        // fallback = 2026-07-15 23:59:59, dynamic = 2026-08-19 23:59:59 -> dynamic wins
        $dueFar = $calculator->calculateDueDate(
            new \DateTimeImmutable('2026-07-01 09:15:00', $tz),
            new \DateTimeImmutable('2026-08-20 00:00:00', $tz),
        );
        self::assertSame('2026-08-19 23:59:59', $dueFar->format('Y-m-d H:i:s'));

        // Exact tie: fallback == dynamic (created 2026-07-01 +14 = 2026-07-15; validFrom 2026-07-16 -1 = 2026-07-15)
        $dueTie = $calculator->calculateDueDate(
            new \DateTimeImmutable('2026-07-01 09:15:00', $tz),
            new \DateTimeImmutable('2026-07-16 00:00:00', $tz),
        );
        self::assertSame('2026-07-15 23:59:59', $dueTie->format('Y-m-d H:i:s'));

        // Custom pricing config is respected (overrides defaults)
        $customCalc = new PermitFinancialCalculator($clock, new PermitPricingConfig(
            paymentDueDays: 5,
            paymentDueDaysBeforeValidity: 2,
            usagePattern: 'CUSTOM-{{code}}-{{nachname}}',
        ));
        $customDue = $customCalc->calculateDueDate(
            new \DateTimeImmutable('2026-07-01 09:15:00', $tz),
            new \DateTimeImmutable('2026-07-02 00:00:00', $tz),
        );
        self::assertSame('2026-07-06 23:59:59', $customDue->format('Y-m-d H:i:s'));
        self::assertSame('CUSTOM-ABCD2345-Test', $customCalc->formatWireTransferReference(PermitCode::fromString('ABCD2345'), 'Test', 'Max'));
    }

    public function testOverdueLevelsAndReminderCooldown(): void
    {
        $tz = AppTimezone::default();
        $clock = new MutableClock();
        $clock->setNow(new \DateTimeImmutable('2026-07-15 23:59:59', $tz));
        $calculator = new PermitFinancialCalculator($clock);
        $dueDate = new \DateTimeImmutable('2026-07-15 23:59:59', $tz);

        // Settled statuses are always level 0 and never receive reminders
        foreach ([PermitPaymentStatus::PAID, PermitPaymentStatus::FREE, PermitPaymentStatus::WAIVED] as $settled) {
            self::assertTrue($settled->isSettled());
            self::assertNotSame('', $settled->label());
            self::assertSame(0, $calculator->overdueLevel($settled, $dueDate, new \DateTimeImmutable('2026-08-01 12:00:00', $tz)));
            self::assertFalse($calculator->canSendReminder($settled, null, new \DateTimeImmutable('2026-08-01 12:00:00', $tz)));
        }

        self::assertFalse(PermitPaymentStatus::UNPAID->isSettled());
        self::assertSame('Offen', PermitPaymentStatus::UNPAID->label());

        // Exact deadline -> 0
        self::assertSame(0, $calculator->overdueLevel(PermitPaymentStatus::UNPAID, $dueDate));
        // 1 second after deadline -> 1
        self::assertSame(1, $calculator->overdueLevel(PermitPaymentStatus::UNPAID, $dueDate, new \DateTimeImmutable('2026-07-16 00:00:00', $tz)));
        // Exact notify cutoff (+2 days) -> 1
        self::assertSame(1, $calculator->overdueLevel(PermitPaymentStatus::UNPAID, $dueDate, new \DateTimeImmutable('2026-07-17 23:59:59', $tz)));
        // Past notify cutoff -> 2
        self::assertSame(2, $calculator->overdueLevel(PermitPaymentStatus::UNPAID, $dueDate, new \DateTimeImmutable('2026-07-18 00:00:00', $tz)));

        // Reminder cooldown (7 days)
        self::assertTrue($calculator->canSendReminder(PermitPaymentStatus::UNPAID, null));
        $lastSent = new \DateTimeImmutable('2026-07-10 10:00:00', $tz);
        self::assertFalse($calculator->canSendReminder(PermitPaymentStatus::UNPAID, $lastSent, new \DateTimeImmutable('2026-07-17 09:59:59', $tz)));
        self::assertTrue($calculator->canSendReminder(PermitPaymentStatus::UNPAID, $lastSent, new \DateTimeImmutable('2026-07-17 10:00:00', $tz)));
    }

    public function testWireTransferReferenceFormattingSanitizationAndSepaLengthBound(): void
    {
        $clock = new MutableClock();
        $clock->setNow(new \DateTimeImmutable('2026-07-01T10:00:00+02:00'));
        $calculator = new PermitFinancialCalculator($clock);

        $ref1 = $calculator->formatWireTransferReference(
            PermitCode::fromString('ZM-0042-BAB123-ABCDEFGH'),
            "  \u{00C4}\u{00D6}\u{00DC}M\u{00FC}ller-Sch\u{00F6}n  ",
            "J\u{00FC}rgen \u{00DF} -",
        );
        self::assertSame('EFG-ABCDEFGH-AeOeUeMueller-Schoen-Juergen ss', $ref1);

        // Missing first name does not leave trailing hyphen
        $ref2 = $calculator->formatWireTransferReference(
            PermitCode::fromString('KLMN2345'),
            'Bauer',
            '',
        );
        self::assertSame('EFG-KLMN2345-Bauer', $ref2);

        // Very long name with trailing hyphen/space at byte 140 is trimmed cleanly
        $prefixLen = strlen('EFG-KLMN2345-');
        $paddedAt140 = str_repeat('A', 140 - $prefixLen - 1).'-EXTRA';
        $refTruncated = $calculator->formatWireTransferReference(
            PermitCode::fromString('KLMN2345'),
            $paddedAt140,
            '',
        );
        self::assertSame(139, strlen($refTruncated));
        self::assertStringEndsNotWith('-', $refTruncated);
        self::assertStringStartsWith('EFG-KLMN2345-', $refTruncated);

        // Exactly 140 characters must NOT be altered
        $exact140Name = str_repeat('B', 140 - $prefixLen);
        $refExact = $calculator->formatWireTransferReference(
            PermitCode::fromString('KLMN2345'),
            $exact140Name,
            '',
        );
        self::assertSame(140, strlen($refExact));
        self::assertSame('EFG-KLMN2345-'.$exact140Name, $refExact);
    }

    public function testPricingConfigValidation(): void
    {
        // Zero offsets are explicitly valid
        $zeroConfig = new PermitPricingConfig(
            paymentDueDays: 0,
            paymentDueDaysBeforeValidity: 0,
            paymentDueNotifyDays: 0,
            reminderCooldownDays: 0,
        );
        self::assertSame(0, $zeroConfig->paymentDueDays);

        $invalidConfigs = [
            static fn (): PermitPricingConfig => new PermitPricingConfig(paymentDueDays: -1),
            static fn (): PermitPricingConfig => new PermitPricingConfig(paymentDueDaysBeforeValidity: -1),
            static fn (): PermitPricingConfig => new PermitPricingConfig(paymentDueNotifyDays: -1),
            static fn (): PermitPricingConfig => new PermitPricingConfig(reminderCooldownDays: -1),
        ];

        foreach ($invalidConfigs as $factory) {
            try {
                $factory();
                self::fail('Expected PermitDomainException for negative day offset.');
            } catch (PermitDomainException $e) {
                self::assertStringContainsString('negative', $e->getMessage());
            }
        }

        try {
            new PermitPricingConfig(usagePattern: '   ');
            self::fail('Expected PermitDomainException for empty usage pattern.');
        } catch (PermitDomainException $e) {
            self::assertStringContainsString('empty', $e->getMessage());
        }
    }
}
