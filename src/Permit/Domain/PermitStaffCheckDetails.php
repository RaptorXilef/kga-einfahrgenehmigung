<?php

declare(strict_types=1);

namespace App\Permit\Domain;

final readonly class PermitStaffCheckDetails
{
    public function __construct(
        public ?string $suspensionReason,
        public ?string $internalComment,
        public ?string $applicantFullName,
        public ?string $company,
        public ?string $email,
        public PermitPaymentStatus $paymentStatus,
        public PermitLifecycleState $lifecycleState,
    ) {
    }
}
