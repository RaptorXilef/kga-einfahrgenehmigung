<?php

declare(strict_types=1);

namespace App\Voucher\Domain;

use App\SharedKernel\Domain\VoucherCode;

final readonly class VoucherRuleSnapshot
{
    public function __construct(
        public string $voucherId,
        public VoucherCode $code,
        public VoucherDiscountType $discountType,
        public int $discountValue,
        public ?int $maxUses,
        public int $usedCount,
        public ?\DateTimeImmutable $validFrom,
        public ?\DateTimeImmutable $validUntil,
        public ?string $allowedTemplateKey,
        public bool $isActive,
    ) {
    }
}
