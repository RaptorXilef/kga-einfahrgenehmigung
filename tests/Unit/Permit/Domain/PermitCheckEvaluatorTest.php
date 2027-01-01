<?php

declare(strict_types=1);

namespace App\Tests\Unit\Permit\Domain;

use App\Permit\Domain\OpeningHoursAndHolidayResolver;
use App\Permit\Domain\PermitCheckEvaluator;
use App\Permit\Domain\PermitCheckSnapshot;
use App\Permit\Domain\PermitCheckStatus;
use App\Permit\Domain\PermitLifecycleState;
use App\Permit\Domain\PermitPaymentStatus;
use App\Permit\Domain\PermitPricingConfig;
use App\Permit\Domain\VehicleType;
use App\SharedKernel\Domain\PermitCode;
use App\SharedKernel\Domain\Time\AppTimezone;
use App\Tests\Support\MutableClock;
use PHPUnit\Framework\TestCase;

final class PermitCheckEvaluatorTest extends TestCase
{
    protected function tearDown(): void
    {
        (new MutableClock())->reset();
        parent::tearDown();
    }

    public function testNotFoundReturnsCleanPublicResult(): void
    {
        $tz = AppTimezone::default();
        $clock = new MutableClock();
        $clock->setNow(new \DateTimeImmutable('2026-07-15 10:00:00', $tz));
        $evaluator = new PermitCheckEvaluator($clock, new OpeningHoursAndHolidayResolver($clock));

        $result = $evaluator->evaluate(null, null, true);

        self::assertSame(PermitCheckStatus::NOT_FOUND, $result->status);
        self::assertFalse($result->status->isEntryAllowed());
        self::assertSame('invalid', $result->status->highLevelCategory());
        self::assertNull($result->code);
        self::assertNull($result->staffDetails);
        self::assertFalse($result->hasStaffDetails());
        self::assertFalse($result->expiresBeforeNextSlot);
    }

    public function testValidPermitDuringOpeningHoursAndRestTimeDuringQuietHours(): void
    {
        $tz = AppTimezone::default();
        $clock = new MutableClock();
        $clock->setNow(new \DateTimeImmutable('2026-07-15 10:00:00', $tz));
        $evaluator = new PermitCheckEvaluator($clock, new OpeningHoursAndHolidayResolver($clock));
        $snapshot = $this->createSnapshot();

        // Valid during morning opening hours
        $validResult = $evaluator->evaluate($snapshot);
        self::assertSame(PermitCheckStatus::VALID, $validResult->status);
        self::assertTrue($validResult->status->isEntryAllowed());
        self::assertSame('valid', $validResult->status->highLevelCategory());
        self::assertSame('std_7', $validResult->templateKey);
        self::assertSame('2026-07-10 00:00:00', $validResult->validFrom?->format('Y-m-d H:i:s'));
        self::assertSame('2026-07-20 23:59:59', $validResult->validUntil?->format('Y-m-d H:i:s'));
        self::assertSame('42', $validResult->plotNumber);
        self::assertSame('B-AB 123', $validResult->licensePlateDisplay);
        self::assertSame(VehicleType::PKW, $validResult->vehicleType);
        self::assertFalse($validResult->isHoliday);
        self::assertNull($validResult->holidayName);
        self::assertSame([], $validResult->holidaysInPeriod);
        self::assertNull($validResult->staffDetails);
        self::assertFalse($validResult->hasStaffDetails());
        self::assertFalse($validResult->expiresBeforeNextSlot);
        self::assertNotEmpty($validResult->openingHours);

        // Holiday check during period containing Tag der Deutschen Einheit (2026-10-03)
        $octoberSnapshot = new PermitCheckSnapshot(
            code: PermitCode::fromString('OCT00001'),
            lifecycleState: PermitLifecycleState::ACTIVE,
            paymentStatus: PermitPaymentStatus::PAID,
            isSuspended: false,
            suspensionReason: null,
            internalComment: null,
            templateKey: 'std_7',
            vehicleType: VehicleType::PKW,
            validFrom: new \DateTimeImmutable('2026-10-01', $tz),
            validUntil: new \DateTimeImmutable('2026-10-07', $tz),
            plotNumber: '42',
            licensePlateDisplay: 'B-AB 123',
            applicantFullName: 'Max Mustermann',
            company: null,
            email: 'max@example.test',
        );
        $holidayResult = $evaluator->evaluate($octoberSnapshot, new \DateTimeImmutable('2026-10-03 10:00:00', $tz));
        self::assertSame(PermitCheckStatus::REST_TIME, $holidayResult->status);
        self::assertTrue($holidayResult->isHoliday);
        self::assertSame('Tag der Deutschen Einheit', $holidayResult->holidayName);
        self::assertCount(1, $holidayResult->holidaysInPeriod);

        // Rest time during summer quiet hours (13:30)
        $restResult = $evaluator->evaluate($snapshot, new \DateTimeImmutable('2026-07-15 13:30:00', $tz));
        self::assertSame(PermitCheckStatus::REST_TIME, $restResult->status);
        self::assertFalse($restResult->status->isEntryAllowed());
        self::assertSame('rest_time', $restResult->status->highLevelCategory());
        self::assertTrue($restResult->isQuietHours);
        self::assertNotNull($restResult->nextAvailableSlot);
        self::assertSame('2026-07-15 15:00:00', $restResult->nextAvailableSlot->format('Y-m-d H:i:s'));
        self::assertFalse($restResult->expiresBeforeNextSlot);

        // Rest time on final day after 20:00 -> expiresBeforeNextSlot = true
        $lastDayEvening = $evaluator->evaluate($snapshot, new \DateTimeImmutable('2026-07-20 20:30:00', $tz));
        self::assertSame(PermitCheckStatus::REST_TIME, $lastDayEvening->status);
        self::assertTrue($lastDayEvening->expiresBeforeNextSlot);
    }

    public function testSecurityBoundaryHidesSuspensionReasonAndPiiPubliclyAndExposesOnlyToStaff(): void
    {
        $tz = AppTimezone::default();
        $clock = new MutableClock();
        $clock->setNow(new \DateTimeImmutable('2026-07-15 10:00:00', $tz));
        $evaluator = new PermitCheckEvaluator($clock, new OpeningHoursAndHolidayResolver($clock));

        $suspendedSnapshot = $this->createSnapshot(
            isSuspended: true,
            suspensionReason: 'Zu schnell gefahren im Hauptweg',
            internalComment: 'Vorstandsbeschluss 12/2026',
        );

        // Public evaluation MUST NEVER include staff details
        $publicResult = $evaluator->evaluate($suspendedSnapshot, null, false);
        self::assertSame(PermitCheckStatus::SUSPENDED, $publicResult->status);
        self::assertSame('suspended', $publicResult->status->highLevelCategory());
        self::assertNull($publicResult->staffDetails);
        self::assertFalse($publicResult->hasStaffDetails());

        // Staff evaluation explicitly includes staff details
        $staffResult = $evaluator->evaluate($suspendedSnapshot, null, true);
        self::assertSame(PermitCheckStatus::SUSPENDED, $staffResult->status);
        self::assertTrue($staffResult->hasStaffDetails());
        self::assertNotNull($staffResult->staffDetails);
        self::assertSame('Zu schnell gefahren im Hauptweg', $staffResult->staffDetails->suspensionReason);
        self::assertSame('Vorstandsbeschluss 12/2026', $staffResult->staffDetails->internalComment);
        self::assertSame('Max Mustermann', $staffResult->staffDetails->applicantFullName);
        self::assertNull($staffResult->staffDetails->company);
        self::assertSame('max@example.test', $staffResult->staffDetails->email);
        self::assertSame(PermitPaymentStatus::PAID, $staffResult->staffDetails->paymentStatus);
        self::assertSame(PermitLifecycleState::ACTIVE, $staffResult->staffDetails->lifecycleState);
    }

    public function testCancelledUnpaidFutureExpiredAndArchivedStatuses(): void
    {
        $tz = AppTimezone::default();
        $clock = new MutableClock();
        $clock->setNow(new \DateTimeImmutable('2026-07-15 10:00:00', $tz));
        $resolver = new OpeningHoursAndHolidayResolver($clock);
        $evaluator = new PermitCheckEvaluator($clock, $resolver);

        self::assertSame(
            PermitCheckStatus::CANCELLED,
            $evaluator->evaluate($this->createSnapshot(lifecycleState: PermitLifecycleState::CANCELLED))->status,
        );

        self::assertSame(
            PermitCheckStatus::UNPAID,
            $evaluator->evaluate($this->createSnapshot(paymentStatus: PermitPaymentStatus::UNPAID))->status,
        );

        // When requirePaymentForValidity = false, unpaid active permit is valid
        $lenientEvaluator = new PermitCheckEvaluator(
            $clock,
            $resolver,
            new PermitPricingConfig(requirePaymentForValidity: false),
        );
        self::assertSame(
            PermitCheckStatus::VALID,
            $lenientEvaluator->evaluate($this->createSnapshot(paymentStatus: PermitPaymentStatus::UNPAID))->status,
        );

        self::assertSame(
            PermitCheckStatus::FUTURE,
            $evaluator->evaluate($this->createSnapshot(), new \DateTimeImmutable('2026-07-09 23:59:59', $tz))->status,
        );

        // Exact start midnight is NOT future (it is REST_TIME before 07:00)
        self::assertSame(
            PermitCheckStatus::REST_TIME,
            $evaluator->evaluate($this->createSnapshot(), new \DateTimeImmutable('2026-07-10 00:00:00', $tz))->status,
        );

        // Exact end 23:59:59 is NOT expired (it is REST_TIME after 20:00)
        self::assertSame(
            PermitCheckStatus::REST_TIME,
            $evaluator->evaluate($this->createSnapshot(), new \DateTimeImmutable('2026-07-20 23:59:59', $tz))->status,
        );

        self::assertSame(
            PermitCheckStatus::EXPIRED,
            $evaluator->evaluate($this->createSnapshot(), new \DateTimeImmutable('2026-07-21 00:00:00', $tz))->status,
        );

        self::assertSame(
            PermitCheckStatus::EXPIRED,
            $evaluator->evaluate($this->createSnapshot(lifecycleState: PermitLifecycleState::ARCHIVED))->status,
        );

        foreach (PermitCheckStatus::cases() as $status) {
            self::assertNotSame('', $status->label());
            self::assertContains($status->highLevelCategory(), ['valid', 'rest_time', 'suspended', 'invalid']);
        }
    }

    private function createSnapshot(
        PermitLifecycleState $lifecycleState = PermitLifecycleState::ACTIVE,
        PermitPaymentStatus $paymentStatus = PermitPaymentStatus::PAID,
        bool $isSuspended = false,
        ?string $suspensionReason = null,
        ?string $internalComment = null,
    ): PermitCheckSnapshot {
        $tz = AppTimezone::default();

        return new PermitCheckSnapshot(
            code: PermitCode::fromString('ABCDEF23'),
            lifecycleState: $lifecycleState,
            paymentStatus: $paymentStatus,
            isSuspended: $isSuspended,
            suspensionReason: $suspensionReason,
            internalComment: $internalComment,
            templateKey: 'std_7',
            vehicleType: VehicleType::PKW,
            validFrom: new \DateTimeImmutable('2026-07-10', $tz),
            validUntil: new \DateTimeImmutable('2026-07-20', $tz),
            plotNumber: '42',
            licensePlateDisplay: 'B-AB 123',
            applicantFullName: 'Max Mustermann',
            company: null,
            email: 'max@example.test',
        );
    }
}
