<?php

declare(strict_types=1);

namespace App\Tests\Unit\SharedKernel\Infrastructure\Crypto;

use App\Contracts\Crypto\CryptoException;
use App\SharedKernel\Infrastructure\Crypto\Aes256GcmSecretEncryptor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class Aes256GcmSecretEncryptorTest extends TestCase
{
    private const string HEX_KEY = '000102030405060708090a0b0c0d0e0f101112131415161718191a1b1c1d1e1f';
    private const string OTHER_HEX_KEY = '1f1e1d1c1b1a191817161514131211100f0e0d0c0b0a09080706050403020100';
    private const string THIRD_HEX_KEY = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    public function testEncryptAndDecryptRoundTripWithHexAndBase64Keys(): void
    {
        $hexEncryptor = new Aes256GcmSecretEncryptor(self::HEX_KEY);
        $rawKey = hex2bin(self::HEX_KEY);
        self::assertIsString($rawKey);
        $base64Encryptor = new Aes256GcmSecretEncryptor('base64:'.base64_encode($rawKey));

        $ciphertext = $hexEncryptor->encrypt('JBSWY3DPEHPK3PXP');
        self::assertMatchesRegularExpression('/^v2:[0-9a-f]{8}:/', $ciphertext);
        self::assertTrue($hexEncryptor->isValidCiphertext($ciphertext));
        self::assertFalse($hexEncryptor->needsReencryption($ciphertext));
        self::assertSame('JBSWY3DPEHPK3PXP', $hexEncryptor->decrypt($ciphertext));
        self::assertSame('JBSWY3DPEHPK3PXP', $base64Encryptor->decrypt($ciphertext));
    }

    public function testEncryptGeneratesFreshRandomIvEveryCall(): void
    {
        $encryptor = new Aes256GcmSecretEncryptor(self::HEX_KEY);
        $first = $encryptor->encrypt('same-secret');
        $second = $encryptor->encrypt('same-secret');

        self::assertNotSame($first, $second);
        self::assertSame('same-secret', $encryptor->decrypt($first));
        self::assertSame('same-secret', $encryptor->decrypt($second));
    }

    public function testEncryptSupportsEmptyPlaintext(): void
    {
        $encryptor = new Aes256GcmSecretEncryptor(self::HEX_KEY);
        $ciphertext = $encryptor->encrypt('');

        self::assertTrue($encryptor->isValidCiphertext($ciphertext));
        self::assertFalse($encryptor->needsReencryption($ciphertext));
        self::assertSame('', $encryptor->decrypt($ciphertext));
    }

    public function testEncryptNeverSkipsPlaintextStartingWithV1OrV2Prefix(): void
    {
        $encryptor = new Aes256GcmSecretEncryptor(self::HEX_KEY);

        foreach (['v1: hallo welt', 'v2:01234567:fake-payload'] as $plainWithPrefix) {
            $encrypted = $encryptor->encrypt($plainWithPrefix);
            self::assertNotSame($plainWithPrefix, $encrypted);
            self::assertTrue($encryptor->isValidCiphertext($encrypted));
            self::assertSame($plainWithPrefix, $encryptor->decrypt($encrypted));

            // Even encrypting an already-valid ciphertext must unconditionally wrap it again (zero prefix bypass).
            $doubleEncrypted = $encryptor->encrypt($encrypted);
            self::assertNotSame($encrypted, $doubleEncrypted);
            self::assertSame($encrypted, $encryptor->decrypt($doubleEncrypted));
            self::assertSame($plainWithPrefix, $encryptor->decrypt($encryptor->decrypt($doubleEncrypted)));
        }
    }

    public function testDecryptsLegacyV1CiphertextsAndFlagsThemForReencryption(): void
    {
        $legacyV1WithActiveKey = $this->createLegacyV1Ciphertext('legacy-totp-secret', self::HEX_KEY);
        $legacyV1WithPreviousKey = $this->createLegacyV1Ciphertext('older-totp-secret', self::OTHER_HEX_KEY);

        $encryptor = new Aes256GcmSecretEncryptor(self::HEX_KEY, self::OTHER_HEX_KEY);

        self::assertTrue($encryptor->isValidCiphertext($legacyV1WithActiveKey));
        self::assertTrue($encryptor->needsReencryption($legacyV1WithActiveKey));
        self::assertSame('legacy-totp-secret', $encryptor->decrypt($legacyV1WithActiveKey));

        self::assertTrue($encryptor->isValidCiphertext($legacyV1WithPreviousKey));
        self::assertTrue($encryptor->needsReencryption($legacyV1WithPreviousKey));
        self::assertSame('older-totp-secret', $encryptor->decrypt($legacyV1WithPreviousKey));
    }

    public function testKeyRingDecryptsPreviousV2KeysAndFlagsReencryption(): void
    {
        $oldEncryptor = new Aes256GcmSecretEncryptor(self::OTHER_HEX_KEY);
        $olderEncryptor = new Aes256GcmSecretEncryptor(self::THIRD_HEX_KEY);

        $oldCiphertext = $oldEncryptor->encrypt('rotated-secret-1');
        $olderCiphertext = $olderEncryptor->encrypt('rotated-secret-2');

        $rawThird = hex2bin(self::THIRD_HEX_KEY);
        self::assertIsString($rawThird);
        $previousKeysList = sprintf(' %s , base64:%s , %s ', self::OTHER_HEX_KEY, base64_encode($rawThird), self::HEX_KEY);

        $rotatedEncryptor = new Aes256GcmSecretEncryptor(self::HEX_KEY, $previousKeysList);

        self::assertTrue($rotatedEncryptor->needsReencryption($oldCiphertext));
        self::assertTrue($rotatedEncryptor->needsReencryption($olderCiphertext));
        self::assertSame('rotated-secret-1', $rotatedEncryptor->decrypt($oldCiphertext));
        self::assertSame('rotated-secret-2', $rotatedEncryptor->decrypt($olderCiphertext));

        $reencrypted = $rotatedEncryptor->encrypt($rotatedEncryptor->decrypt($oldCiphertext));
        self::assertFalse($rotatedEncryptor->needsReencryption($reencrypted));

        $newOnlyEncryptor = new Aes256GcmSecretEncryptor(self::HEX_KEY);
        self::assertSame('rotated-secret-1', $newOnlyEncryptor->decrypt($reencrypted));
    }

    public function testDecryptRejectsTamperedCiphertextOrWrongKey(): void
    {
        $encryptor = new Aes256GcmSecretEncryptor(self::HEX_KEY);
        $otherEncryptor = new Aes256GcmSecretEncryptor(self::OTHER_HEX_KEY);

        $ciphertext = $encryptor->encrypt('sensitive-totp-secret');

        $parts = explode(':', $ciphertext, 3);
        self::assertCount(3, $parts);
        $raw = base64_decode($parts[2], true);
        self::assertIsString($raw);
        $tamperedRaw = $raw;
        $lastIndex = strlen($tamperedRaw) - 1;
        $tamperedRaw[$lastIndex] = chr(ord($tamperedRaw[$lastIndex]) ^ 0xFF);
        $tampered = sprintf('%s:%s:%s', $parts[0], $parts[1], base64_encode($tamperedRaw));

        try {
            $encryptor->decrypt($tampered);
            self::fail('Expected CryptoException for tampered ciphertext.');
        } catch (CryptoException) {
            // expected
        }

        $this->expectException(CryptoException::class);
        $otherEncryptor->decrypt($ciphertext);
    }

    public function testIsValidCiphertextRejectsMalformedOrShortValues(): void
    {
        $encryptor = new Aes256GcmSecretEncryptor(self::HEX_KEY);
        $valid28 = base64_encode(str_repeat('a', 28));
        $short27 = base64_encode(str_repeat('a', 27));

        self::assertFalse($encryptor->isValidCiphertext(''));
        self::assertFalse($encryptor->isValidCiphertext('v1:'));
        self::assertFalse($encryptor->isValidCiphertext('v2:'.base64_encode(str_repeat('a', 32))));
        self::assertFalse($encryptor->isValidCiphertext('v2:ZZZZZZZZ:'.$valid28));
        self::assertFalse($encryptor->isValidCiphertext('v2:0123456:'.$valid28));
        self::assertFalse($encryptor->isValidCiphertext('v3:01234567:'.$valid28));
        self::assertFalse($encryptor->isValidCiphertext('v1:not base64!'));
        self::assertFalse($encryptor->isValidCiphertext('v2:01234567:not base64!'));
        self::assertFalse($encryptor->isValidCiphertext('v1:'.$short27));
        self::assertFalse($encryptor->isValidCiphertext('v2:01234567:'.$short27));

        self::assertTrue($encryptor->isValidCiphertext('v1:'.$valid28));
        self::assertTrue($encryptor->isValidCiphertext('v2:01234567:'.$valid28));
        self::assertTrue($encryptor->needsReencryption('malformed'));

        $this->expectException(CryptoException::class);
        $encryptor->decrypt('v1:'.$short27);
    }

    #[DataProvider('provideInvalidKeys')]
    public function testMissingOrInvalidKeyFailsClosed(string $badKey): void
    {
        $encryptor = new Aes256GcmSecretEncryptor($badKey);

        $this->expectException(CryptoException::class);
        $encryptor->encrypt('secret');
    }

    public function testInvalidPreviousKeyFailsClosed(): void
    {
        $encryptor = new Aes256GcmSecretEncryptor(self::HEX_KEY, 'not-a-valid-key');

        $this->expectException(CryptoException::class);
        $encryptor->encrypt('secret');
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function provideInvalidKeys(): iterable
    {
        yield 'empty' => [''];
        yield 'whitespace' => ['   '];
        yield 'short string' => ['too-short'];
        yield 'invalid base64' => ['base64:!!!'];
        yield 'short base64' => ['base64:'.base64_encode('short-key')];
        yield 'non-hex 64 chars' => [str_repeat('z', 64)];
    }

    private function createLegacyV1Ciphertext(string $plaintext, string $hexKey): string
    {
        $binaryKey = hex2bin($hexKey);
        self::assertIsString($binaryKey);
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $binaryKey, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        self::assertIsString($ciphertext);

        return 'v1:'.base64_encode($iv.$tag.$ciphertext);
    }
}
