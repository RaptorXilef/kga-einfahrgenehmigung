<?php

declare(strict_types=1);

namespace App\SharedKernel\Infrastructure\Crypto;

use App\Contracts\Crypto\CryptoException;
use App\Contracts\Crypto\SecretEncryptorInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class Aes256GcmSecretEncryptor implements SecretEncryptorInterface
{
    private const string CIPHER = 'aes-256-gcm';
    private const string V1_PREFIX = 'v1:';
    private const string V2_PREFIX = 'v2:';
    private const int IV_LENGTH = 12;
    private const int TAG_LENGTH = 16;
    private const int MIN_RAW_LENGTH = self::IV_LENGTH + self::TAG_LENGTH;

    /** @var array{activeKey: string, activeKeyId: string, keysById: array<string, string>}|null */
    private ?array $keyRing = null;

    public function __construct(
        #[Autowire(param: 'app.encryption_key')]
        private readonly string $rawKey,
        #[Autowire(param: 'app.encryption_previous_keys')]
        private readonly string $rawPreviousKeys = '',
    ) {
    }

    public function encrypt(string $plaintext): string
    {
        $keyRing = $this->resolveKeyRing();

        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $keyRing['activeKey'],
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            self::TAG_LENGTH,
        );

        if (!is_string($ciphertext) || strlen($tag) !== self::TAG_LENGTH) {
            throw new CryptoException('Verschluesselung fehlgeschlagen.');
        }

        return sprintf('%s%s:%s', self::V2_PREFIX, $keyRing['activeKeyId'], base64_encode($iv.$tag.$ciphertext));
    }

    public function decrypt(string $ciphertext): string
    {
        $keysById = $this->resolveKeyRing()['keysById'];

        $envelope = $this->decodeEnvelope($ciphertext);
        if ($envelope === null) {
            throw new CryptoException('Ungueltiges verschluesseltes Datenformat.');
        }

        if ($envelope['version'] === 'v2') {
            $keyId = $envelope['keyId'];
            if ($keyId === null || !isset($keysById[$keyId])) {
                throw new CryptoException('Entschluesselung fehlgeschlagen: Unbekannte Schluessel-ID.');
            }

            $plaintext = $this->decryptRaw($envelope['raw'], $keysById[$keyId]);
            if ($plaintext === null) {
                throw new CryptoException('Entschluesselung fehlgeschlagen: Schluessel oder Authentifizierungs-Tag ungueltig.');
            }

            return $plaintext;
        }

        foreach ($keysById as $candidateKey) {
            $plaintext = $this->decryptRaw($envelope['raw'], $candidateKey);
            if ($plaintext !== null) {
                return $plaintext;
            }
        }

        throw new CryptoException('Entschluesselung fehlgeschlagen: Schluessel oder Authentifizierungs-Tag ungueltig.');
    }

    public function isValidCiphertext(string $value): bool
    {
        return $this->decodeEnvelope($value) !== null;
    }

    public function needsReencryption(string $ciphertext): bool
    {
        $activeKeyId = $this->resolveKeyRing()['activeKeyId'];

        $envelope = $this->decodeEnvelope($ciphertext);
        if ($envelope === null) {
            return true;
        }

        if ($envelope['version'] !== 'v2') {
            return true;
        }

        return $envelope['keyId'] !== $activeKeyId;
    }

    /**
     * @return array{version: 'v1'|'v2', keyId: ?string, raw: string}|null
     */
    private function decodeEnvelope(string $value): ?array
    {
        if (str_starts_with($value, self::V2_PREFIX)) {
            $rest = substr($value, strlen(self::V2_PREFIX));
            $separatorPos = strpos($rest, ':');
            if ($separatorPos === false) {
                return null;
            }

            $keyId = substr($rest, 0, $separatorPos);
            if (preg_match('/^[0-9a-f]{8}$/', $keyId) !== 1) {
                return null;
            }

            $raw = $this->decodeStrictBase64Payload(substr($rest, $separatorPos + 1));
            if ($raw === null) {
                return null;
            }

            return [
                'version' => 'v2',
                'keyId' => $keyId,
                'raw' => $raw,
            ];
        }

        if (str_starts_with($value, self::V1_PREFIX)) {
            $raw = $this->decodeStrictBase64Payload(substr($value, strlen(self::V1_PREFIX)));
            if ($raw === null) {
                return null;
            }

            return [
                'version' => 'v1',
                'keyId' => null,
                'raw' => $raw,
            ];
        }

        return null;
    }

    private function decodeStrictBase64Payload(string $encoded): ?string
    {
        if ($encoded === '' || preg_match('/^[A-Za-z0-9+\/]+=*$/', $encoded) !== 1) {
            return null;
        }

        $raw = base64_decode($encoded, true);
        if (!is_string($raw) || strlen($raw) < self::MIN_RAW_LENGTH) {
            return null;
        }

        return $raw;
    }

    private function decryptRaw(string $raw, string $key): ?string
    {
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

        return is_string($plaintext) ? $plaintext : null;
    }

    /**
     * @return array{activeKey: string, activeKeyId: string, keysById: array<string, string>}
     */
    private function resolveKeyRing(): array
    {
        if ($this->keyRing !== null) {
            return $this->keyRing;
        }

        $activeKey = EncryptionKeyParser::parseSingleKey($this->rawKey, 'APP_ENCRYPTION_KEY');
        $activeKeyId = EncryptionKeyParser::computeKeyId($activeKey);

        $keysById = [$activeKeyId => $activeKey];
        foreach (EncryptionKeyParser::parseOptionalKeyList($this->rawPreviousKeys, 'APP_ENCRYPTION_PREVIOUS_KEYS') as $previousKey) {
            $previousKeyId = EncryptionKeyParser::computeKeyId($previousKey);
            $keysById[$previousKeyId] ??= $previousKey;
        }

        $this->keyRing = [
            'activeKey' => $activeKey,
            'activeKeyId' => $activeKeyId,
            'keysById' => $keysById,
        ];

        return $this->keyRing;
    }
}
