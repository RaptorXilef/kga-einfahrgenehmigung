<?php

declare(strict_types=1);

namespace App\Voucher\Infrastructure\Persistence;

use App\Contracts\Voucher\VoucherCheckoutPortInterface;
use App\Contracts\Voucher\VoucherQuoteRequest;
use App\Contracts\Voucher\VoucherQuoteResult;
use App\Contracts\Voucher\VoucherRedemptionException;
use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Domain\MoneyCents;
use App\SharedKernel\Domain\Time\AppTimezone;
use App\SharedKernel\Domain\VoucherCode;
use App\Voucher\Domain\VoucherDiscountCalculator;
use App\Voucher\Domain\VoucherDiscountType;
use App\Voucher\Domain\VoucherRuleSnapshot;
use App\Voucher\Infrastructure\Persistence\Repository\VoucherRepository;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\Uid\Uuid;

final readonly class VoucherCheckoutAdapter implements VoucherCheckoutPortInterface
{
    public function __construct(
        private VoucherRepository $voucherRepository,
        private Connection $connection,
        private VoucherDiscountCalculator $calculator,
        private ClockInterface $clock,
    ) {
    }

    public function previewQuote(VoucherQuoteRequest $request): VoucherQuoteResult
    {
        try {
            $code = VoucherCode::fromString($request->code);
        } catch (\InvalidArgumentException) {
            return VoucherQuoteResult::invalid(
                basePriceCents: $request->basePriceCents,
                errorCode: 'invalid_format',
                errorMessage: 'Bitte geben Sie einen gueltigen Gutscheincode ein (3 bis 50 Zeichen, nur Buchstaben, Ziffern, Bindestrich oder Unterstrich).',
            );
        }

        $voucher = $this->voucherRepository->findByCode($code);
        if ($voucher === null) {
            return VoucherQuoteResult::invalid(
                basePriceCents: $request->basePriceCents,
                errorCode: 'not_found',
                errorMessage: 'Dieser Gutscheincode wurde nicht gefunden.',
                normalizedCode: $code->value(),
            );
        }

        return $this->calculator->evaluate(
            voucher: $voucher->toRuleSnapshot(),
            basePrice: MoneyCents::fromCents($request->basePriceCents),
            templateKey: $request->templateKey,
            referenceDate: $request->referenceDate,
        );
    }

    public function redeemAtomically(VoucherQuoteRequest $request, string $permitId): VoucherQuoteResult
    {
        if ($this->connection->getTransactionNestingLevel() < 1) {
            throw new \LogicException('VoucherCheckoutAdapter::redeemAtomically() must execute inside an active DBAL transaction.');
        }

        try {
            $code = VoucherCode::fromString($request->code);
        } catch (\InvalidArgumentException $e) {
            throw new VoucherRedemptionException('Der angegebene Gutscheincode hat ein ungueltiges Format.', 'invalid_format', 0, $e);
        }

        // Read directly via DBAL inside the active transaction to avoid any stale ORM identity map state.
        /** @var array<string, mixed>|false $row */
        $row = $this->connection->fetchAssociative(
            'SELECT id, code, discount_type, discount_value, max_uses, used_count, valid_from, valid_until, allowed_template_key, is_active '
            .'FROM vouchers WHERE code = :code',
            ['code' => $code->value()],
        );

        if ($row === false) {
            throw new VoucherRedemptionException('Dieser Gutscheincode wurde nicht gefunden.', 'not_found');
        }

        $berlinTz = AppTimezone::default();
        $validFromRaw = is_string($row['valid_from'] ?? null) && $row['valid_from'] !== '' ? $row['valid_from'] : null;
        $validUntilRaw = is_string($row['valid_until'] ?? null) && $row['valid_until'] !== '' ? $row['valid_until'] : null;

        $snapshot = new VoucherRuleSnapshot(
            voucherId: (string) $row['id'],
            code: VoucherCode::fromString((string) $row['code']),
            discountType: VoucherDiscountType::from((string) $row['discount_type']),
            discountValue: (int) $row['discount_value'],
            maxUses: $row['max_uses'] !== null ? (int) $row['max_uses'] : null,
            usedCount: (int) $row['used_count'],
            validFrom: $validFromRaw !== null ? new \DateTimeImmutable(substr($validFromRaw, 0, 10).' 00:00:00', $berlinTz) : null,
            validUntil: $validUntilRaw !== null ? new \DateTimeImmutable(substr($validUntilRaw, 0, 10).' 00:00:00', $berlinTz) : null,
            allowedTemplateKey: is_string($row['allowed_template_key'] ?? null) && $row['allowed_template_key'] !== ''
                ? $row['allowed_template_key']
                : null,
            isActive: (bool) $row['is_active'],
        );

        $quote = $this->calculator->evaluate(
            voucher: $snapshot,
            basePrice: MoneyCents::fromCents($request->basePriceCents),
            templateKey: $request->templateKey,
            referenceDate: $request->referenceDate,
        );

        if (!$quote->isValid) {
            throw new VoucherRedemptionException($quote->errorMessage ?? 'Dieser Gutscheincode kann derzeit nicht eingeloest werden.', $quote->errorCode ?? 'ineligible');
        }

        $nowUtc = $this->clock->now()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $todayYmd = $request->referenceDate->setTimezone($berlinTz)->format('Y-m-d');

        // Atomic conditional DBAL UPDATE: eliminates TOCTOU race conditions on both MariaDB and SQLite.
        $affectedRows = $this->connection->executeStatement(
            'UPDATE vouchers '
            .'SET used_count = used_count + 1, updated_at = :now '
            .'WHERE id = :id '
            .'AND is_active = 1 '
            .'AND (max_uses IS NULL OR used_count < max_uses) '
            .'AND (valid_from IS NULL OR valid_from <= :today) '
            .'AND (valid_until IS NULL OR valid_until >= :today) '
            .'AND (allowed_template_key IS NULL OR allowed_template_key = :templateKey)',
            [
                'now' => $nowUtc,
                'id' => $snapshot->voucherId,
                'today' => $todayYmd,
                'templateKey' => $request->templateKey,
            ],
        );

        if ((int) $affectedRows !== 1) {
            throw new VoucherRedemptionException('Dieser Gutscheincode wurde zwischenzeitlich aufgebraucht, deaktiviert oder ist nicht mehr gueltig.', 'atomic_claim_failed');
        }

        try {
            $this->connection->executeStatement(
                'INSERT INTO voucher_redemptions (id, voucher_id, permit_id, discount_cents, redeemed_at) '
                .'VALUES (:id, :voucherId, :permitId, :discountCents, :redeemedAt)',
                [
                    'id' => Uuid::v4()->toRfc4122(),
                    'voucherId' => $snapshot->voucherId,
                    'permitId' => $permitId,
                    'discountCents' => $quote->discountCents,
                    'redeemedAt' => $nowUtc,
                ],
            );
        } catch (UniqueConstraintViolationException $e) {
            throw new VoucherRedemptionException('Fuer diese Genehmigung wurde bereits ein Gutschein eingeloest.', 'duplicate_permit_redemption', 0, $e);
        }

        return $quote;
    }
}
