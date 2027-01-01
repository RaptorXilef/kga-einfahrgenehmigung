<?php

declare(strict_types=1);

namespace App\Voucher\Domain;

use App\SharedKernel\Domain\VoucherCode;

final readonly class VoucherCodeGenerator
{
    public const int MAX_BATCH_SIZE = 50;
    private const string ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const int MAX_PREFIX_LENGTH = 20;

    public function generate(?string $prefix = null): VoucherCode
    {
        $normalizedPrefix = $this->normalizePrefix($prefix);

        return VoucherCode::fromString(sprintf(
            '%s-%s-%s',
            $normalizedPrefix,
            $this->randomBlock(4),
            $this->randomBlock(4),
        ));
    }

    /**
     * @param list<string> $existingCodes
     *
     * @return list<VoucherCode>
     */
    public function generateBatch(int $count, ?string $prefix = null, array $existingCodes = []): array
    {
        if ($count < 1 || $count > self::MAX_BATCH_SIZE) {
            throw new VoucherDomainException(sprintf('Die Anzahl fuer die Stapel-Erstellung muss zwischen 1 und %d liegen.', self::MAX_BATCH_SIZE));
        }

        $seen = [];
        foreach ($existingCodes as $code) {
            $seen[strtoupper(trim($code))] = true;
        }

        $codes = [];
        $maxAttempts = $count * 25;
        $attempts = 0;

        while (count($codes) < $count) {
            ++$attempts;
            if ($attempts > $maxAttempts) {
                throw new VoucherDomainException('Es konnten nicht genuegend eindeutige Gutscheincodes erzeugt werden.');
            }

            $candidate = $this->generate($prefix);
            $value = $candidate->value();
            if (isset($seen[$value])) {
                continue;
            }

            $seen[$value] = true;
            $codes[] = $candidate;
        }

        return $codes;
    }

    private function normalizePrefix(?string $prefix): string
    {
        if ($prefix === null || trim($prefix) === '') {
            return 'V';
        }

        $cleaned = strtoupper(trim($prefix));
        $cleaned = rtrim($cleaned, '-_');
        if ($cleaned === '' || strlen($cleaned) > self::MAX_PREFIX_LENGTH) {
            throw new VoucherDomainException(sprintf('Das Gutschein-Praefix darf maximal %d Zeichen lang sein.', self::MAX_PREFIX_LENGTH));
        }

        if (preg_match('/^[A-Z0-9][A-Z0-9_-]*$/', $cleaned) !== 1) {
            throw new VoucherDomainException('Das Gutschein-Praefix darf nur Buchstaben, Ziffern, Bindestriche und Unterstriche enthalten.');
        }

        return $cleaned;
    }

    private function randomBlock(int $length): string
    {
        $maxIndex = strlen(self::ALPHABET) - 1;
        $block = '';
        for ($i = 0; $i < $length; ++$i) {
            $block .= self::ALPHABET[random_int(0, $maxIndex)];
        }

        return $block;
    }
}
