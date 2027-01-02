<?php

declare(strict_types=1);

namespace App\Contracts\Finance;

final readonly class FinancePermitRecordDto
{
    public function __construct(
        public string $id,
        public string $code,
        public string $templateKey,
        public string $templateLabel,
        public string $vehicleType,
        public string $vehicleTypeLabel,
        public string $lifecycleState,
        public string $paymentStatus,
        public int $priceCents,
        public int $discountCents,
        public ?string $voucherCode,
        public \DateTimeImmutable $validFrom,
        public \DateTimeImmutable $validUntil,
        public \DateTimeImmutable $createdAt,
        public ?\DateTimeImmutable $paidAt,
        public ?\DateTimeImmutable $lastReminderAt,
        public \DateTimeImmutable $dueDate,
        public int $overdueLevel,
        public bool $canSendReminder,
        public string $sepaReference,
        public bool $isAnonymized,
        public string $plotNumberDisplay,
        public string $licensePlateDisplay,
        public ?string $applicantName,
        public ?string $applicantEmail,
        public bool $isSuspended,
    ) {
    }
}
