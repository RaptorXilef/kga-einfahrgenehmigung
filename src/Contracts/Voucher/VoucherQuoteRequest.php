<?php

declare(strict_types=1);

namespace App\Contracts\Voucher;

final readonly class VoucherQuoteRequest
{
    public function __construct(
        public string $code,
        public string $templateKey,
        public int $basePriceCents,
        public \DateTimeImmutable $referenceDate,
    ) {
    }
}
