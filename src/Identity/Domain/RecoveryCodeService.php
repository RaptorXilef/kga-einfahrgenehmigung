<?php

declare(strict_types=1);

namespace App\Identity\Domain;

final class RecoveryCodeService
{
    public const int DEFAULT_COUNT = 8;
    public const int DEFAULT_BCRYPT_COST = 10;
    private const string ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const int GROUPS = 3;
    private const int GROUP_LENGTH = 4;

    /**
     * @return list<string>
     */
    public static function generateCodes(int $count = self::DEFAULT_COUNT): array
    {
        if ($count < 1 || $count > 20) {
            throw new IdentityInvariantException('Die Anzahl der Notfall-Codes muss zwischen 1 und 20 liegen.');
        }

        $codes = [];
        $seen = [];
        $maxIndex = strlen(self::ALPHABET) - 1;

        while (count($codes) < $count) {
            $groups = [];
            for ($g = 0; $g < self::GROUPS; ++$g) {
                $chunk = '';
                for ($c = 0; $c < self::GROUP_LENGTH; ++$c) {
                    $chunk .= self::ALPHABET[random_int(0, $maxIndex)];
                }
                $groups[] = $chunk;
            }

            $formatted = implode('-', $groups);
            if (!isset($seen[$formatted])) {
                $seen[$formatted] = true;
                $codes[] = $formatted;
            }
        }

        return $codes;
    }

    public static function normalize(string $raw): string
    {
        return strtoupper(preg_replace('/[\s-]+/', '', trim($raw)) ?? '');
    }

    /**
     * @param list<string> $plainCodes
     *
     * @return list<string>
     */
    public static function hashCodes(array $plainCodes, int $bcryptCost = self::DEFAULT_BCRYPT_COST): array
    {
        if ($bcryptCost < 4 || $bcryptCost > 14) {
            throw new IdentityInvariantException('Ungueltiger Hash-Kostenfaktor fuer Notfall-Codes.');
        }

        $hashes = [];
        foreach ($plainCodes as $code) {
            $normalized = self::normalize($code);
            if ($normalized === '') {
                continue;
            }

            $hashes[] = password_hash($normalized, PASSWORD_BCRYPT, ['cost' => $bcryptCost]);
        }

        return $hashes;
    }

    /**
     * @param list<string> $hashedCodes
     *
     * @return list<string>|null remaining hashes if a code matched, or null if invalid
     */
    public static function verifyAndConsume(string $inputCode, array $hashedCodes): ?array
    {
        $normalized = self::normalize($inputCode);
        if (strlen($normalized) < 8 || $hashedCodes === []) {
            return null;
        }

        $matchedIndex = null;
        foreach ($hashedCodes as $index => $hash) {
            if ($matchedIndex === null && password_verify($normalized, $hash)) {
                $matchedIndex = $index;
            }
        }

        if ($matchedIndex === null) {
            return null;
        }

        $remaining = [];
        foreach ($hashedCodes as $index => $hash) {
            if ($index !== $matchedIndex) {
                $remaining[] = $hash;
            }
        }

        return $remaining;
    }
}
