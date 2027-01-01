<?php

declare(strict_types=1);

namespace App\Permit\Domain;

final readonly class PermitPricingConfig
{
    public function __construct(
        public int $paymentDueDays = 14,
        public int $paymentDueDaysBeforeValidity = 1,
        public int $paymentDueNotifyDays = 2,
        public int $reminderCooldownDays = 7,
        public bool $requirePaymentForValidity = true,
        public string $usagePattern = 'EFG-{{code}}-{{nachname}}-{{vorname}}',
    ) {
        if ($this->paymentDueDays < 0 || $this->paymentDueDaysBeforeValidity < 0 || $this->paymentDueNotifyDays < 0 || $this->reminderCooldownDays < 0) {
            throw new PermitDomainException('Pricing day offsets must not be negative.');
        }

        if (trim($this->usagePattern) === '') {
            throw new PermitDomainException('Wire transfer usage pattern must not be empty.');
        }
    }

    public static function defaults(): self
    {
        return new self();
    }
}
