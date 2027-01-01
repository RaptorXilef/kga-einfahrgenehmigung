<?php

declare(strict_types=1);

namespace App\Contracts\Voucher;

final readonly class VoucherQuoteResult
{
    public function __construct(
        public bool $isValid,
        public ?string $normalizedCode,
        public int $discountCents,
        public int $finalPriceCents,
        public ?string $discountLabel,
        public ?string $errorMessage,
        public ?string $voucherId,
        public ?string $errorCode = null,
    ) {
    }

    public static function valid(
        string $voucherId,
        string $normalizedCode,
        int $discountCents,
        int $finalPriceCents,
        string $discountLabel,
    ): self {
        return new self(
            isValid: true,
            normalizedCode: $normalizedCode,
            discountCents: $discountCents,
            finalPriceCents: $finalPriceCents,
            discountLabel: $discountLabel,
            errorMessage: null,
            voucherId: $voucherId,
            errorCode: null,
        );
    }

    public static function invalid(
        int $basePriceCents,
        string $errorCode,
        string $errorMessage,
        ?string $normalizedCode = null,
        ?string $voucherId = null,
    ): self {
        return new self(
            isValid: false,
            normalizedCode: $normalizedCode,
            discountCents: 0,
            finalPriceCents: $basePriceCents,
            discountLabel: null,
            errorMessage: $errorMessage,
            voucherId: $voucherId,
            errorCode: $errorCode,
        );
    }
}
