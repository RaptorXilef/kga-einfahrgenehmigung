<?php

declare(strict_types=1);

namespace App\Tests\Unit\Voucher\Domain;

use App\SharedKernel\Domain\MoneyCents;
use App\SharedKernel\Domain\Time\AppTimezone;
use App\SharedKernel\Domain\VoucherCode;
use App\Voucher\Domain\VoucherDiscountCalculator;
use App\Voucher\Domain\VoucherDiscountType;
use App\Voucher\Domain\VoucherDomainException;
use App\Voucher\Domain\VoucherRuleSnapshot;
use App\Voucher\Domain\VoucherStatus;
use PHPUnit\Framework\TestCase;

final class VoucherDiscountCalculatorTest extends TestCase
{
    private VoucherDiscountCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new VoucherDiscountCalculator();
    }

    public function testDiscountTypeLabelsAndFormatting(): void
    {
        self::assertSame('Kostenlos (100 %)', VoucherDiscountType::FREE->label());
        self::assertSame('Prozentrabatt', VoucherDiscountType::PERCENT->label());
        self::assertSame('Festbetrag', VoucherDiscountType::FIXED_CENTS->label());

        self::assertSame('Kostenlos (100 %)', VoucherDiscountType::FREE->formatDiscountLabel(0));
        self::assertSame('25 % Rabatt', VoucherDiscountType::PERCENT->formatDiscountLabel(25));
        self::assertSame('Festbetrag (-3,50 EUR)', VoucherDiscountType::FIXED_CENTS->formatDiscountLabel(350));

        self::assertSame('Aktiv', VoucherStatus::ACTIVE->label());
        self::assertSame('Deaktiviert', VoucherStatus::INACTIVE->label());
        self::assertSame('Geplant', VoucherStatus::SCHEDULED->label());
        self::assertSame('Abgelaufen', VoucherStatus::EXPIRED->label());
        self::assertSame('Aufgebraucht', VoucherStatus::EXHAUSTED->label());
    }

    public function testEvaluatesFreeVoucherToZeroCents(): void
    {
        $snapshot = $this->makeSnapshot(VoucherDiscountType::FREE, 0);
        $now = new \DateTimeImmutable('2026-07-15T12:00:00+02:00');

        $result = $this->calculator->evaluate($snapshot, MoneyCents::fromCents(1000), 'std_7', $now);

        self::assertTrue($result->isValid);
        self::assertSame('V-TEST-0001', $result->normalizedCode);
        self::assertSame('voucher-1', $result->voucherId);
        self::assertSame(1000, $result->discountCents);
        self::assertSame(0, $result->finalPriceCents);
        self::assertSame('Kostenlos (100 %)', $result->discountLabel);
        self::assertNull($result->errorCode);
        self::assertNull($result->errorMessage);
    }

    public function testEvaluatesPercentVoucherWithHalfUpRounding(): void
    {
        $snapshot = $this->makeSnapshot(VoucherDiscountType::PERCENT, 33);
        $now = new \DateTimeImmutable('2026-07-15T12:00:00+02:00');

        // 300 cents * 33% = 99 cents discount -> 201 cents final
        $result = $this->calculator->evaluate($snapshot, MoneyCents::fromCents(300), 'std_7', $now);

        self::assertTrue($result->isValid);
        self::assertSame(99, $result->discountCents);
        self::assertSame(201, $result->finalPriceCents);
        self::assertSame('33 % Rabatt', $result->discountLabel);

        // 100% discount results in 0 cents
        $fullPercent = $this->makeSnapshot(VoucherDiscountType::PERCENT, 100);
        $fullResult = $this->calculator->evaluate($fullPercent, MoneyCents::fromCents(300), 'std_7', $now);
        self::assertTrue($fullResult->isValid);
        self::assertSame(300, $fullResult->discountCents);
        self::assertSame(0, $fullResult->finalPriceCents);

        // 1% on 300 cents = 3 cents discount
        $minPercent = $this->makeSnapshot(VoucherDiscountType::PERCENT, 1);
        $minResult = $this->calculator->evaluate($minPercent, MoneyCents::fromCents(300), 'std_7', $now);
        self::assertTrue($minResult->isValid);
        self::assertSame(3, $minResult->discountCents);
        self::assertSame(297, $minResult->finalPriceCents);
    }

    public function testEvaluatesFixedCentsVoucherAndFloorsFinalPriceAtZero(): void
    {
        $now = new \DateTimeImmutable('2026-07-15T12:00:00+02:00');

        // Fixed 2,00 EUR off 3,00 EUR -> 1,00 EUR
        $partial = $this->makeSnapshot(VoucherDiscountType::FIXED_CENTS, 200);
        $partialResult = $this->calculator->evaluate($partial, MoneyCents::fromCents(300), 'std_7', $now);
        self::assertTrue($partialResult->isValid);
        self::assertSame(200, $partialResult->discountCents);
        self::assertSame(100, $partialResult->finalPriceCents);
        self::assertSame('Festbetrag (-2,00 EUR)', $partialResult->discountLabel);

        // Fixed 10,00 EUR off 3,00 EUR -> clamped to 3,00 EUR discount, 0,00 EUR final
        $exceeding = $this->makeSnapshot(VoucherDiscountType::FIXED_CENTS, 1000);
        $clampedResult = $this->calculator->evaluate($exceeding, MoneyCents::fromCents(300), 'std_7', $now);
        self::assertTrue($clampedResult->isValid);
        self::assertSame(300, $clampedResult->discountCents);
        self::assertSame(0, $clampedResult->finalPriceCents);
        self::assertSame('Festbetrag (-10,00 EUR)', $clampedResult->discountLabel);
    }

    public function testRejectsInactiveBeforeValidFromAfterValidUntilExhaustedAndWrongTemplate(): void
    {
        $tz = AppTimezone::default();
        $today = new \DateTimeImmutable('2026-07-15T12:00:00+02:00');

        // Inactive
        $inactive = $this->makeSnapshot(VoucherDiscountType::FREE, 0, isActive: false);
        $inactiveRes = $this->calculator->evaluate($inactive, MoneyCents::fromCents(300), 'std_7', $today);
        self::assertFalse($inactiveRes->isValid);
        self::assertSame('inactive', $inactiveRes->errorCode);
        self::assertSame(0, $inactiveRes->discountCents);
        self::assertSame(300, $inactiveRes->finalPriceCents);
        self::assertStringContainsString('deaktiviert', (string) $inactiveRes->errorMessage);

        // Before validFrom (2026-07-16)
        $future = $this->makeSnapshot(
            VoucherDiscountType::FREE,
            0,
            validFrom: new \DateTimeImmutable('2026-07-16', $tz),
        );
        $futureRes = $this->calculator->evaluate($future, MoneyCents::fromCents(300), 'std_7', $today);
        self::assertFalse($futureRes->isValid);
        self::assertSame('not_yet_valid', $futureRes->errorCode);
        self::assertStringContainsString('16.07.2026', (string) $futureRes->errorMessage);

        // Exact validFrom boundary is inclusive
        $exactStart = $this->makeSnapshot(
            VoucherDiscountType::FREE,
            0,
            validFrom: new \DateTimeImmutable('2026-07-15', $tz),
            validUntil: new \DateTimeImmutable('2026-07-15', $tz),
        );
        self::assertTrue($this->calculator->evaluate($exactStart, MoneyCents::fromCents(300), 'std_7', $today)->isValid);

        // After validUntil (2026-07-14)
        $expired = $this->makeSnapshot(
            VoucherDiscountType::FREE,
            0,
            validUntil: new \DateTimeImmutable('2026-07-14', $tz),
        );
        $expiredRes = $this->calculator->evaluate($expired, MoneyCents::fromCents(300), 'std_7', $today);
        self::assertFalse($expiredRes->isValid);
        self::assertSame('expired', $expiredRes->errorCode);
        self::assertStringContainsString('14.07.2026', (string) $expiredRes->errorMessage);

        // Exhausted (usedCount === maxUses)
        $exhausted = $this->makeSnapshot(VoucherDiscountType::FREE, 0, maxUses: 2, usedCount: 2);
        $exhaustedRes = $this->calculator->evaluate($exhausted, MoneyCents::fromCents(300), 'std_7', $today);
        self::assertFalse($exhaustedRes->isValid);
        self::assertSame('exhausted', $exhaustedRes->errorCode);

        // Unlimited maxUses === null stays valid regardless of usedCount
        $unlimited = $this->makeSnapshot(VoucherDiscountType::FREE, 0, maxUses: null, usedCount: 99);
        self::assertTrue($this->calculator->evaluate($unlimited, MoneyCents::fromCents(300), 'std_7', $today)->isValid);

        // Remaining use (usedCount < maxUses) stays valid
        $remaining = $this->makeSnapshot(VoucherDiscountType::FREE, 0, maxUses: 2, usedCount: 1);
        self::assertTrue($this->calculator->evaluate($remaining, MoneyCents::fromCents(300), 'std_7', $today)->isValid);

        // Template mismatch vs match
        $restricted = $this->makeSnapshot(VoucherDiscountType::FREE, 0, allowedTemplateKey: 'std_14');
        $mismatchRes = $this->calculator->evaluate($restricted, MoneyCents::fromCents(300), 'std_7', $today);
        self::assertFalse($mismatchRes->isValid);
        self::assertSame('template_mismatch', $mismatchRes->errorCode);
        self::assertTrue($this->calculator->evaluate($restricted, MoneyCents::fromCents(500), 'std_14', $today)->isValid);
    }

    public function testResolvesAllVoucherStatusesWithCorrectPrecedence(): void
    {
        $tz = AppTimezone::default();
        $today = new \DateTimeImmutable('2026-07-15T12:00:00+02:00');

        self::assertSame(
            VoucherStatus::INACTIVE,
            $this->calculator->resolveStatus($this->makeSnapshot(VoucherDiscountType::FREE, 0, maxUses: 1, usedCount: 1, isActive: false), $today),
        );
        self::assertSame(
            VoucherStatus::EXHAUSTED,
            $this->calculator->resolveStatus($this->makeSnapshot(VoucherDiscountType::FREE, 0, maxUses: 1, usedCount: 1, validUntil: new \DateTimeImmutable('2026-07-01', $tz)), $today),
        );
        self::assertSame(
            VoucherStatus::EXPIRED,
            $this->calculator->resolveStatus($this->makeSnapshot(VoucherDiscountType::FREE, 0, validUntil: new \DateTimeImmutable('2026-07-14', $tz)), $today),
        );
        self::assertSame(
            VoucherStatus::SCHEDULED,
            $this->calculator->resolveStatus($this->makeSnapshot(VoucherDiscountType::FREE, 0, validFrom: new \DateTimeImmutable('2026-07-16', $tz)), $today),
        );
        self::assertSame(
            VoucherStatus::ACTIVE,
            $this->calculator->resolveStatus($this->makeSnapshot(VoucherDiscountType::FREE, 0, validFrom: new \DateTimeImmutable('2026-07-15', $tz), validUntil: new \DateTimeImmutable('2026-07-15', $tz)), $today),
        );
    }

    public function testValidateConfigurationEnforcesDomainInvariants(): void
    {
        $tz = AppTimezone::default();

        // Valid configurations pass
        $this->calculator->validateConfiguration(VoucherDiscountType::FREE, 0, null, 0, null, null);
        $this->calculator->validateConfiguration(VoucherDiscountType::PERCENT, 1, 1, 1, new \DateTimeImmutable('2026-07-15', $tz), new \DateTimeImmutable('2026-07-15', $tz));
        $this->calculator->validateConfiguration(VoucherDiscountType::PERCENT, 100, 10, 5, null, null);
        $this->calculator->validateConfiguration(VoucherDiscountType::FIXED_CENTS, 1, null, 0, null, null);

        $invalidCases = [
            'negative used count' => fn () => $this->calculator->validateConfiguration(VoucherDiscountType::FREE, 0, null, -1, null, null),
            'free with non-zero value' => fn () => $this->calculator->validateConfiguration(VoucherDiscountType::FREE, 10, null, 0, null, null),
            'percent 0' => fn () => $this->calculator->validateConfiguration(VoucherDiscountType::PERCENT, 0, null, 0, null, null),
            'percent 101' => fn () => $this->calculator->validateConfiguration(VoucherDiscountType::PERCENT, 101, null, 0, null, null),
            'fixed 0' => fn () => $this->calculator->validateConfiguration(VoucherDiscountType::FIXED_CENTS, 0, null, 0, null, null),
            'maxUses 0' => fn () => $this->calculator->validateConfiguration(VoucherDiscountType::FREE, 0, 0, 0, null, null),
            'maxUses < usedCount' => fn () => $this->calculator->validateConfiguration(VoucherDiscountType::FREE, 0, 2, 3, null, null),
            'validUntil < validFrom' => fn () => $this->calculator->validateConfiguration(VoucherDiscountType::FREE, 0, null, 0, new \DateTimeImmutable('2026-07-20', $tz), new \DateTimeImmutable('2026-07-19', $tz)),
            'calculate percent 0' => fn (): MoneyCents => $this->calculator->calculateDiscountAmount(VoucherDiscountType::PERCENT, 0, MoneyCents::fromCents(300)),
            'calculate percent 101' => fn (): MoneyCents => $this->calculator->calculateDiscountAmount(VoucherDiscountType::PERCENT, 101, MoneyCents::fromCents(300)),
            'calculate fixed 0' => fn (): MoneyCents => $this->calculator->calculateDiscountAmount(VoucherDiscountType::FIXED_CENTS, 0, MoneyCents::fromCents(300)),
        ];

        foreach ($invalidCases as $label => $callback) {
            try {
                $callback();
                self::fail(sprintf('Expected VoucherDomainException for case "%s".', $label));
            } catch (VoucherDomainException $e) {
                self::assertNotSame('', $e->getMessage());
            }
        }
    }

    private function makeSnapshot(
        VoucherDiscountType $discountType,
        int $discountValue,
        ?int $maxUses = 5,
        int $usedCount = 0,
        ?\DateTimeImmutable $validFrom = null,
        ?\DateTimeImmutable $validUntil = null,
        ?string $allowedTemplateKey = null,
        bool $isActive = true,
    ): VoucherRuleSnapshot {
        return new VoucherRuleSnapshot(
            voucherId: 'voucher-1',
            code: VoucherCode::fromString('V-TEST-0001'),
            discountType: $discountType,
            discountValue: $discountValue,
            maxUses: $maxUses,
            usedCount: $usedCount,
            validFrom: $validFrom,
            validUntil: $validUntil,
            allowedTemplateKey: $allowedTemplateKey,
            isActive: $isActive,
        );
    }
}
