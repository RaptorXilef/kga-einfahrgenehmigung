<?php

declare(strict_types=1);

namespace App\Contracts\Voucher;

final class VoucherRedemptionException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode = 'redemption_failed',
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
