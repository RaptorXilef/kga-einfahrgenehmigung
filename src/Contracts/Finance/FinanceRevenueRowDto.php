<?php

declare(strict_types=1);

namespace App\Contracts\Finance;

final readonly class FinanceRevenueRowDto
{
    public function __construct(
        public ?\DateTimeImmutable $paidAt,
        public \DateTimeImmutable $createdAt,
        public int $priceCents,
        public int $discountCents,
        public string $paymentStatus,
        public string $lifecycleState,
        public string $templateKey,
        public string $templateLabel,
        public string $vehicleType,
        public string $vehicleTypeLabel,
    ) {
    }
}
