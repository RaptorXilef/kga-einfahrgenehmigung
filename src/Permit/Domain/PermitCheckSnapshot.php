<?php

declare(strict_types=1);

namespace App\Permit\Domain;

use App\SharedKernel\Domain\PermitCode;

final readonly class PermitCheckSnapshot
{
    public function __construct(
        public PermitCode $code,
        public PermitLifecycleState $lifecycleState,
        public PermitPaymentStatus $paymentStatus,
        public bool $isSuspended,
        public ?string $suspensionReason,
        public ?string $internalComment,
        public string $templateKey,
        public VehicleType $vehicleType,
        public \DateTimeImmutable $validFrom,
        public \DateTimeImmutable $validUntil,
        public ?string $plotNumber,
        public ?string $licensePlateDisplay,
        public ?string $applicantFullName,
        public ?string $company,
        public ?string $email,
    ) {
    }
}
