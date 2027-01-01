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

    public function testEncryptAndDecryptRoundTripWithHexAndBase64Keys(): void
    {
        $hexEncryptor = new Aes256GcmSecretEncryptor(self::HEX_KEY);
        $rawKey = hex2bin(self::HEX_KEY);
        self::assertIsString($rawKey);
        $base64Encryptor = new Aes256GcmSecretEncryptor('base64:'.base64_encode($rawKey));

        $ciphertext = $hexEncryptor->encrypt('JBSWY3DPEHPK3PXP');
        self::assertStringStartsWith('v1:', $ciphertext);
        self::assertTrue($hexEncryptor->isValidCiphertext($ciphertext));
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
        self::assertSame('', $encryptor->decrypt($ciphertext));
    }

    public function testEncryptNeverSkipsPlaintextStartingWithV1Prefix(): void
    {
        $encryptor = new Aes256GcmSecretEncryptor(self::HEX_KEY);

        $plainWithPrefix = 'v1: hallo welt';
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

    public function testDecryptRejectsTamperedCiphertextOrWrongKey(): void
    {
        $encryptor = new Aes256GcmSecretEncryptor(self::HEX_KEY);
        $otherEncryptor = new Aes256GcmSecretEncryptor(self::OTHER_HEX_KEY);

        $ciphertext = $encryptor->encrypt('sensitive-totp-secret');

        $raw = base64_decode(substr($ciphertext, 3), true);
        self::assertIsString($raw);
        $tamperedRaw = $raw;
        $lastIndex = strlen($tamperedRaw) - 1;
        $tamperedRaw[$lastIndex] = chr(ord($tamperedRaw[$lastIndex]) ^ 0xFF);
        $tampered = 'v1:'.base64_encode($tamperedRaw);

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

        self::assertFalse($encryptor->isValidCiphertext(''));
        self::assertFalse($encryptor->isValidCiphertext('v1:'));
        self::assertFalse($encryptor->isValidCiphertext('v2:'.base64_encode(str_repeat('a', 32))));
        self::assertFalse($encryptor->isValidCiphertext('v1:not base64!'));
        self::assertFalse($encryptor->isValidCiphertext('v1:'.base64_encode(str_repeat('a', 27))));
        self::assertTrue($encryptor->isValidCiphertext('v1:'.base64_encode(str_repeat('a', 28))));

        $this->expectException(CryptoException::class);
        $encryptor->decrypt('v1:'.base64_encode(str_repeat('a', 27)));
    }

    #[DataProvider('provideInvalidKeys')]
    public function testMissingOrInvalidKeyFailsClosed(string $badKey): void
    {
        $encryptor = new Aes256GcmSecretEncryptor($badKey);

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
}
