<?php

declare(strict_types=1);

namespace App\Permit\Domain;

use App\SharedKernel\Domain\MoneyCents;
use App\SharedKernel\Domain\Time\AppTimezone;

final readonly class PermitTemplate
{
    /**
     * @param array<string, MoneyCents> $pricesByVehicleType
     */
    public function __construct(
        public string $key,
        public PermitTemplateType $type,
        public string $label,
        public ?int $fixedDays,
        public array $pricesByVehicleType,
        public bool $isPublic,
    ) {
        if (trim($this->key) === '') {
            throw new PermitDomainException('Permit template key must not be empty.');
        }

        if ($this->fixedDays !== null && $this->fixedDays < 1) {
            throw new PermitDomainException('Permit template fixed days must be at least 1.');
        }

        foreach (VehicleType::cases() as $vehicleType) {
            if (!isset($this->pricesByVehicleType[$vehicleType->value])) {
                throw new PermitDomainException(sprintf('Permit template "%s" is missing price for vehicle type "%s".', $this->key, $vehicleType->value));
            }
        }
    }

    public function priceFor(VehicleType $vehicleType): MoneyCents
    {
        return $this->pricesByVehicleType[$vehicleType->value];
    }

    public function isCustomDuration(): bool
    {
        return $this->fixedDays === null;
    }

    public function isPermanent(): bool
    {
        return $this->type === PermitTemplateType::PERMANENT;
    }

    public function computeEndDate(
        \DateTimeImmutable $validFrom,
        ?\DateTimeImmutable $customValidUntil = null,
    ): \DateTimeImmutable {
        $tz = AppTimezone::default();
        $startDate = $validFrom->setTimezone($tz)->setTime(0, 0, 0);

        if ($this->fixedDays !== null) {
            $daysToAdd = max(0, $this->fixedDays - 1);

            return $startDate->modify(sprintf('+%d days', $daysToAdd));
        }

        if ($customValidUntil === null) {
            throw new PermitDomainException(sprintf('Permit template "%s" requires an explicit end date.', $this->key));
        }

        $endDate = $customValidUntil->setTimezone($tz)->setTime(0, 0, 0);
        if ($endDate < $startDate) {
            throw new PermitDomainException('Permit end date must not be before start date.');
        }

        return $endDate;
    }
}
