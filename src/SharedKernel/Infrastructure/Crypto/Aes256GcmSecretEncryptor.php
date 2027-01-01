<?php

declare(strict_types=1);

namespace App\SharedKernel\Infrastructure\Crypto;

use App\Contracts\Crypto\CryptoException;
use App\Contracts\Crypto\SecretEncryptorInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class Aes256GcmSecretEncryptor implements SecretEncryptorInterface
{
    private const string CIPHER = 'aes-256-gcm';
    private const string PREFIX = 'v1:';
    private const int KEY_LENGTH = 32;
    private const int IV_LENGTH = 12;
    private const int TAG_LENGTH = 16;
    private const int MIN_RAW_LENGTH = self::IV_LENGTH + self::TAG_LENGTH;

    private ?string $binaryKey = null;

    public function __construct(
        #[Autowire(param: 'app.encryption_key')]
        private readonly string $rawKey,
    ) {
    }

    public function encrypt(string $plaintext): string
    {
        $key = $this->resolveKey();
        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            self::TAG_LENGTH,
        );

        if (!is_string($ciphertext) || strlen($tag) !== self::TAG_LENGTH) {
            throw new CryptoException('Verschluesselung fehlgeschlagen.');
        }

        return self::PREFIX.base64_encode($iv.$tag.$ciphertext);
    }

    public function decrypt(string $ciphertext): string
    {
        $key = $this->resolveKey();
        $raw = $this->decodeEnvelope($ciphertext);
        if ($raw === null) {
            throw new CryptoException('Ungueltiges verschluesseltes Datenformat.');
        }

        $iv = substr($raw, 0, self::IV_LENGTH);
        $tag = substr($raw, self::IV_LENGTH, self::TAG_LENGTH);
        $payload = substr($raw, self::MIN_RAW_LENGTH);

        $plaintext = openssl_decrypt(
            $payload,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
        );

        if (!is_string($plaintext)) {
            throw new CryptoException('Entschluesselung fehlgeschlagen: Schluessel oder Authentifizierungs-Tag ungueltig.');
        }

        return $plaintext;
    }

    public function isValidCiphertext(string $value): bool
    {
        return $this->decodeEnvelope($value) !== null;
    }

    private function decodeEnvelope(string $value): ?string
    {
        if (!str_starts_with($value, self::PREFIX)) {
            return null;
        }

        $encoded = substr($value, strlen(self::PREFIX));
        if ($encoded === '' || preg_match('/^[A-Za-z0-9+\/]+=*$/', $encoded) !== 1) {
            return null;
        }

        $raw = base64_decode($encoded, true);
        if (!is_string($raw) || strlen($raw) < self::MIN_RAW_LENGTH) {
            return null;
        }

        return $raw;
    }

    private function resolveKey(): string
    {
        if ($this->binaryKey !== null) {
            return $this->binaryKey;
        }

        $trimmed = trim($this->rawKey);
        if ($trimmed === '') {
            throw new CryptoException('APP_ENCRYPTION_KEY ist nicht konfiguriert. Bitte einen 32-Byte-Schluessel (base64:... oder 64 Hex-Zeichen) in .env.local oder .env.prod.local setzen.');
        }

        if (str_starts_with($trimmed, 'base64:')) {
            $encoded = substr($trimmed, 7);
            if ($encoded === '' || preg_match('/^[A-Za-z0-9+\/]+=*$/', $encoded) !== 1) {
                throw new CryptoException('APP_ENCRYPTION_KEY enthaelt ungueltiges Base64.');
            }

            $decoded = base64_decode($encoded, true);
            if (!is_string($decoded) || strlen($decoded) !== self::KEY_LENGTH) {
                throw new CryptoException('APP_ENCRYPTION_KEY muss exakt 32 Byte lang sein.');
            }

            $this->binaryKey = $decoded;

            return $this->binaryKey;
        }

        if (strlen($trimmed) === self::KEY_LENGTH * 2 && ctype_xdigit($trimmed)) {
            $decoded = hex2bin($trimmed);
            if (is_string($decoded) && strlen($decoded) === self::KEY_LENGTH) {
                $this->binaryKey = $decoded;

                return $this->binaryKey;
            }
        }

        throw new CryptoException('APP_ENCRYPTION_KEY muss im Format "base64:<32-Byte-Base64>" oder als 64-stelliger Hex-Schluessel vorliegen.');
    }
}
