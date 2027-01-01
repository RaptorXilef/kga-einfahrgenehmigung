<?php

declare(strict_types=1);

namespace App\Voucher\Domain;

use App\Contracts\Voucher\VoucherQuoteResult;
use App\SharedKernel\Domain\MoneyCents;
use App\SharedKernel\Domain\Time\AppTimezone;

final readonly class VoucherDiscountCalculator
{
    public function evaluate(
        VoucherRuleSnapshot $voucher,
        MoneyCents $basePrice,
        string $templateKey,
        \DateTimeImmutable $referenceDate,
    ): VoucherQuoteResult {
        $berlinTz = AppTimezone::default();
        $todayYmd = $referenceDate->setTimezone($berlinTz)->format('Y-m-d');
        $normalizedCode = $voucher->code->value();

        if (!$voucher->isActive) {
            return VoucherQuoteResult::invalid(
                basePriceCents: $basePrice->cents(),
                errorCode: 'inactive',
                errorMessage: 'Dieser Gutscheincode ist derzeit deaktiviert.',
                normalizedCode: $normalizedCode,
                voucherId: $voucher->voucherId,
            );
        }

        if ($voucher->validFrom !== null) {
            $validFromLocal = $voucher->validFrom->setTimezone($berlinTz);
            if ($todayYmd < $validFromLocal->format('Y-m-d')) {
                return VoucherQuoteResult::invalid(
                    basePriceCents: $basePrice->cents(),
                    errorCode: 'not_yet_valid',
                    errorMessage: sprintf('Dieser Gutscheincode ist erst ab dem %s gueltig.', $validFromLocal->format('d.m.Y')),
                    normalizedCode: $normalizedCode,
                    voucherId: $voucher->voucherId,
                );
            }
        }

        if ($voucher->validUntil !== null) {
            $validUntilLocal = $voucher->validUntil->setTimezone($berlinTz);
            if ($todayYmd > $validUntilLocal->format('Y-m-d')) {
                return VoucherQuoteResult::invalid(
                    basePriceCents: $basePrice->cents(),
                    errorCode: 'expired',
                    errorMessage: sprintf('Dieser Gutscheincode ist am %s abgelaufen.', $validUntilLocal->format('d.m.Y')),
                    normalizedCode: $normalizedCode,
                    voucherId: $voucher->voucherId,
                );
            }
        }

        if ($voucher->maxUses !== null && $voucher->usedCount >= $voucher->maxUses) {
            return VoucherQuoteResult::invalid(
                basePriceCents: $basePrice->cents(),
                errorCode: 'exhausted',
                errorMessage: 'Dieser Gutscheincode wurde bereits vollstaendig eingeloest.',
                normalizedCode: $normalizedCode,
                voucherId: $voucher->voucherId,
            );
        }

        if ($voucher->allowedTemplateKey !== null && $voucher->allowedTemplateKey !== $templateKey) {
            return VoucherQuoteResult::invalid(
                basePriceCents: $basePrice->cents(),
                errorCode: 'template_mismatch',
                errorMessage: 'Dieser Gutscheincode gilt nicht fuer die gewaehlte Genehmigungsart.',
                normalizedCode: $normalizedCode,
                voucherId: $voucher->voucherId,
            );
        }

        $discount = $this->calculateDiscountAmount($voucher->discountType, $voucher->discountValue, $basePrice);
        $finalPrice = $basePrice->subtract($discount);

        return VoucherQuoteResult::valid(
            voucherId: $voucher->voucherId,
            normalizedCode: $normalizedCode,
            discountCents: $discount->cents(),
            finalPriceCents: $finalPrice->cents(),
            discountLabel: $voucher->discountType->formatDiscountLabel($voucher->discountValue),
        );
    }

    public function calculateDiscountAmount(
        VoucherDiscountType $discountType,
        int $discountValue,
        MoneyCents $basePrice,
    ): MoneyCents {
        return match ($discountType) {
            VoucherDiscountType::FREE => $basePrice,
            VoucherDiscountType::PERCENT => $this->calculatePercentDiscount($discountValue, $basePrice),
            VoucherDiscountType::FIXED_CENTS => $this->calculateFixedDiscount($discountValue, $basePrice),
        };
    }

    public function resolveStatus(VoucherRuleSnapshot $voucher, \DateTimeImmutable $referenceDate): VoucherStatus
    {
        if (!$voucher->isActive) {
            return VoucherStatus::INACTIVE;
        }

        if ($voucher->maxUses !== null && $voucher->usedCount >= $voucher->maxUses) {
            return VoucherStatus::EXHAUSTED;
        }

        $berlinTz = AppTimezone::default();
        $todayYmd = $referenceDate->setTimezone($berlinTz)->format('Y-m-d');

        if ($voucher->validUntil !== null && $todayYmd > $voucher->validUntil->setTimezone($berlinTz)->format('Y-m-d')) {
            return VoucherStatus::EXPIRED;
        }

        if ($voucher->validFrom !== null && $todayYmd < $voucher->validFrom->setTimezone($berlinTz)->format('Y-m-d')) {
            return VoucherStatus::SCHEDULED;
        }

        return VoucherStatus::ACTIVE;
    }

    public function validateConfiguration(
        VoucherDiscountType $discountType,
        int $discountValue,
        ?int $maxUses,
        int $usedCount,
        ?\DateTimeImmutable $validFrom,
        ?\DateTimeImmutable $validUntil,
    ): void {
        if ($usedCount < 0) {
            throw new VoucherDomainException('Die Anzahl der Einloesungen darf nicht negativ sein.');
        }

        if ($discountType === VoucherDiscountType::FREE && $discountValue !== 0) {
            throw new VoucherDomainException('Kostenlose Gutscheine muessen den Rabattwert 0 haben.');
        }

        if ($discountType === VoucherDiscountType::PERCENT && ($discountValue < 1 || $discountValue > 100)) {
            throw new VoucherDomainException('Der Prozentrabatt muss zwischen 1 und 100 Prozent liegen.');
        }

        if ($discountType === VoucherDiscountType::FIXED_CENTS && $discountValue < 1) {
            throw new VoucherDomainException('Der Festbetrag muss groesser als 0,00 EUR sein.');
        }

        if ($maxUses !== null) {
            if ($maxUses < 1) {
                throw new VoucherDomainException('Die maximale Anzahl an Einloesungen muss mindestens 1 betragen oder leer bleiben.');
            }
            if ($maxUses < $usedCount) {
                throw new VoucherDomainException(sprintf('Die maximale Anzahl an Einloesungen (%d) darf nicht kleiner als die bisherigen Einloesungen (%d) sein.', $maxUses, $usedCount));
            }
        }

        if ($validFrom !== null && $validUntil !== null) {
            $berlinTz = AppTimezone::default();
            if ($validUntil->setTimezone($berlinTz)->format('Y-m-d') < $validFrom->setTimezone($berlinTz)->format('Y-m-d')) {
                throw new VoucherDomainException('Das Enddatum darf nicht vor dem Startdatum liegen.');
            }
        }
    }

    private function calculatePercentDiscount(int $percent, MoneyCents $basePrice): MoneyCents
    {
        if ($percent < 1 || $percent > 100) {
            throw new VoucherDomainException('Der Prozentrabatt muss zwischen 1 und 100 Prozent liegen.');
        }

        $finalPrice = $basePrice->applyPercentDiscount($percent);

        return $basePrice->subtract($finalPrice);
    }

    private function calculateFixedDiscount(int $fixedCents, MoneyCents $basePrice): MoneyCents
    {
        if ($fixedCents < 1) {
            throw new VoucherDomainException('Der Festbetrag muss groesser als 0,00 EUR sein.');
        }

        return MoneyCents::fromCents(min($fixedCents, $basePrice->cents()));
    }
}
