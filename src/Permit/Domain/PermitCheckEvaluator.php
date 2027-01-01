<?php

declare(strict_types=1);

namespace App\Permit\Domain;

use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Domain\Time\AppTimezone;

final readonly class PermitCheckEvaluator
{
    private PermitPricingConfig $pricingConfig;

    public function __construct(
        private ClockInterface $clock,
        private OpeningHoursAndHolidayResolver $openingHoursResolver,
        ?PermitPricingConfig $pricingConfig = null,
    ) {
        $this->pricingConfig = $pricingConfig ?? PermitPricingConfig::defaults();
    }

    public function evaluate(
        ?PermitCheckSnapshot $permit,
        ?\DateTimeImmutable $at = null,
        bool $includeStaffDetails = false,
    ): PermitCheckResult {
        $tz = AppTimezone::default();
        $now = ($at ?? $this->clock->now())->setTimezone($tz);
        $holidayName = $this->openingHoursResolver->holidayName($now);
        $isHoliday = $holidayName !== null;
        $isQuietHours = $this->openingHoursResolver->isQuietHoursAt($now);

        if ($permit === null) {
            return new PermitCheckResult(
                status: PermitCheckStatus::NOT_FOUND,
                code: null,
                templateKey: null,
                validFrom: null,
                validUntil: null,
                plotNumber: null,
                licensePlateDisplay: null,
                vehicleType: null,
                isQuietHours: $isQuietHours,
                isHoliday: $isHoliday,
                holidayName: $holidayName,
                nextAvailableSlot: null,
                expiresBeforeNextSlot: false,
                openingHours: [],
                holidaysInPeriod: [],
                staffDetails: null,
            );
        }

        $startAt = $permit->validFrom->setTimezone($tz)->setTime(0, 0, 0);
        $endAt = $permit->validUntil->setTimezone($tz)->setTime(23, 59, 59);
        $openingHours = $this->openingHoursResolver->openingHoursForDateRange($startAt, $endAt);
        $holidaysInPeriod = $this->openingHoursResolver->holidaysInRange($startAt, $endAt);

        $staffDetails = $includeStaffDetails
            ? new PermitStaffCheckDetails(
                suspensionReason: $permit->suspensionReason,
                internalComment: $permit->internalComment,
                applicantFullName: $permit->applicantFullName,
                company: $permit->company,
                email: $permit->email,
                paymentStatus: $permit->paymentStatus,
                lifecycleState: $permit->lifecycleState,
            )
            : null;

        $nextSlot = null;
        $expiresBeforeNextSlot = false;

        if ($permit->isSuspended) {
            $status = PermitCheckStatus::SUSPENDED;
        } elseif ($permit->lifecycleState === PermitLifecycleState::CANCELLED) {
            $status = PermitCheckStatus::CANCELLED;
        } elseif ($this->pricingConfig->requirePaymentForValidity && !$permit->paymentStatus->isSettled()) {
            $status = PermitCheckStatus::UNPAID;
        } elseif ($now < $startAt) {
            $status = PermitCheckStatus::FUTURE;
        } elseif ($now > $endAt || $permit->lifecycleState === PermitLifecycleState::ARCHIVED) {
            $status = PermitCheckStatus::EXPIRED;
        } elseif ($this->openingHoursResolver->isEntryAllowedAt($now)) {
            $status = PermitCheckStatus::VALID;
        } else {
            $status = PermitCheckStatus::REST_TIME;
            $nextSlot = $this->openingHoursResolver->nextAvailableSlot($now);
            $expiresBeforeNextSlot = $nextSlot === null || $nextSlot > $endAt;
        }

        return new PermitCheckResult(
            status: $status,
            code: $permit->code,
            templateKey: $permit->templateKey,
            validFrom: $startAt,
            validUntil: $endAt,
            plotNumber: $permit->plotNumber,
            licensePlateDisplay: $permit->licensePlateDisplay,
            vehicleType: $permit->vehicleType,
            isQuietHours: $isQuietHours,
            isHoliday: $isHoliday,
            holidayName: $holidayName,
            nextAvailableSlot: $nextSlot,
            expiresBeforeNextSlot: $expiresBeforeNextSlot,
            openingHours: $openingHours,
            holidaysInPeriod: $holidaysInPeriod,
            staffDetails: $staffDetails,
        );
    }
}
