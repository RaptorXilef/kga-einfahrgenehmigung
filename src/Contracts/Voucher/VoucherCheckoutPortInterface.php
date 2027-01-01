<?php

declare(strict_types=1);

namespace App\Contracts\Voucher;

interface VoucherCheckoutPortInterface
{
    public function previewQuote(VoucherQuoteRequest $request): VoucherQuoteResult;

    /**
     * Atomically redeems the voucher and records the redemption row inside the caller's active DBAL transaction.
     *
     * @throws VoucherRedemptionException if the voucher cannot be redeemed (e.g. exhausted, expired, inactive, wrong template, duplicate permit)
     */
    public function redeemAtomically(VoucherQuoteRequest $request, string $permitId): VoucherQuoteResult;
}
