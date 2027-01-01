<?php

declare(strict_types=1);

namespace App\Permit\Domain;

use App\SharedKernel\Domain\PermitCode;

final readonly class PermitCheckResult
{
    /**
     * @param list<OpeningHoursPeriodBlock> $openingHours
     * @param list<HolidayEntry>            $holidaysInPeriod
     */
    public function __construct(
        public PermitCheckStatus $status,
        public ?PermitCode $code,
        public ?string $templateKey,
        public ?\DateTimeImmutable $validFrom,
        public ?\DateTimeImmutable $validUntil,
        public ?string $plotNumber,
        public ?string $licensePlateDisplay,
        public ?VehicleType $vehicleType,
        public bool $isQuietHours,
        public bool $isHoliday,
        public ?string $holidayName,
        public ?\DateTimeImmutable $nextAvailableSlot,
        public bool $expiresBeforeNextSlot,
        public array $openingHours,
        public array $holidaysInPeriod,
        public ?PermitStaffCheckDetails $staffDetails,
    ) {
    }

    public function hasStaffDetails(): bool
    {
        return $this->staffDetails !== null;
    }
}
