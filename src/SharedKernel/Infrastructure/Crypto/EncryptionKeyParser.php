<?php

declare(strict_types=1);

namespace App\SharedKernel\Infrastructure\Crypto;

use App\Contracts\Crypto\CryptoException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final class EncryptionKeyParser
{
    public const int KEY_LENGTH = 32;

    private function __construct()
    {
    }

    public static function parseSingleKey(string $rawKey, string $envName): string
    {
        $trimmed = trim($rawKey);
        if ($trimmed === '') {
            throw new CryptoException(sprintf('%s ist nicht konfiguriert. Bitte einen 32-Byte-Schluessel (base64:... oder 64 Hex-Zeichen) in .env.local oder .env.prod.local setzen.', $envName));
        }

        if (str_starts_with($trimmed, 'base64:')) {
            $encoded = substr($trimmed, 7);
            if ($encoded === '' || preg_match('/^[A-Za-z0-9+\/]+=*$/', $encoded) !== 1) {
                throw new CryptoException(sprintf('%s enthaelt ungueltiges Base64.', $envName));
            }

            $decoded = base64_decode($encoded, true);
            if (!is_string($decoded) || strlen($decoded) !== self::KEY_LENGTH) {
                throw new CryptoException(sprintf('%s muss exakt 32 Byte lang sein.', $envName));
            }

            return $decoded;
        }

        if (strlen($trimmed) === self::KEY_LENGTH * 2 && ctype_xdigit($trimmed)) {
            $decoded = hex2bin($trimmed);
            if (is_string($decoded) && strlen($decoded) === self::KEY_LENGTH) {
                return $decoded;
            }
        }

        throw new CryptoException(sprintf('%s muss im Format "base64:<32-Byte-Base64>" oder als 64-stelliger Hex-Schluessel vorliegen.', $envName));
    }

    /**
     * @return list<string>
     */
    public static function parseOptionalKeyList(string $rawList, string $envName): array
    {
        $trimmed = trim($rawList);
        if ($trimmed === '') {
            return [];
        }

        $keys = [];
        $seen = [];
        foreach (explode(',', $trimmed) as $segment) {
            $entry = trim($segment);
            if ($entry === '') {
                continue;
            }

            $binary = self::parseSingleKey($entry, $envName);
            $id = self::computeKeyId($binary);
            if (isset($seen[$id])) {
                continue;
            }

            $seen[$id] = true;
            $keys[] = $binary;
        }

        return $keys;
    }

    public static function computeKeyId(string $binaryKey): string
    {
        return substr(hash('sha256', $binaryKey), 0, 8);
    }
}
