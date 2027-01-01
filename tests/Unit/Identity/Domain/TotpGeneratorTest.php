<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Domain;

use App\Identity\Domain\Base32Codec;
use App\Identity\Domain\IdentityInvariantException;
use App\Identity\Domain\TotpGenerator;
use PHPUnit\Framework\TestCase;

final class TotpGeneratorTest extends TestCase
{
    private const string RFC_SECRET_BASE32 = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'; // "12345678901234567890"

    public function testMatchesOfficialRfc6238Sha1Vectors(): void
    {
        self::assertSame(self::RFC_SECRET_BASE32, Base32Codec::encode('12345678901234567890'));

        // Official RFC 6238 Appendix B 8-digit SHA-1 test vectors truncated to 6 digits (mod 10^6).
        $vectors = [
            59 => '287082',
            1_111_111_109 => '081804',
            1_111_111_111 => '050471',
            1_234_567_890 => '005924',
            2_000_000_000 => '279037',
            20_000_000_000 => '353130',
        ];

        foreach ($vectors as $timestamp => $expectedCode) {
            $slice = TotpGenerator::currentSlice($timestamp);
            self::assertSame($expectedCode, TotpGenerator::codeForSlice(self::RFC_SECRET_BASE32, $slice));
        }
    }

    public function testVerifyCodeSupportsWindowToleranceAndBlocksReplay(): void
    {
        $timestamp = 1_234_567_890;
        $currentSlice = TotpGenerator::currentSlice($timestamp);

        $previousCode = TotpGenerator::codeForSlice(self::RFC_SECRET_BASE32, $currentSlice - 1);
        $currentCode = TotpGenerator::codeForSlice(self::RFC_SECRET_BASE32, $currentSlice);
        $nextCode = TotpGenerator::codeForSlice(self::RFC_SECRET_BASE32, $currentSlice + 1);
        $tooOldCode = TotpGenerator::codeForSlice(self::RFC_SECRET_BASE32, $currentSlice - 2);
        $tooNewCode = TotpGenerator::codeForSlice(self::RFC_SECRET_BASE32, $currentSlice + 2);

        self::assertSame($currentSlice - 1, TotpGenerator::verifyCode(self::RFC_SECRET_BASE32, $previousCode, $timestamp, null));
        self::assertSame($currentSlice, TotpGenerator::verifyCode(self::RFC_SECRET_BASE32, ' '.substr($currentCode, 0, 3).' '.substr($currentCode, 3).' ', $timestamp, null));
        self::assertSame($currentSlice + 1, TotpGenerator::verifyCode(self::RFC_SECRET_BASE32, $nextCode, $timestamp, null));
        self::assertNull(TotpGenerator::verifyCode(self::RFC_SECRET_BASE32, $tooOldCode, $timestamp, null));
        self::assertNull(TotpGenerator::verifyCode(self::RFC_SECRET_BASE32, $tooNewCode, $timestamp, null));

        // Replay protection: same slice or older slice must be rejected once recorded.
        self::assertNull(TotpGenerator::verifyCode(self::RFC_SECRET_BASE32, $currentCode, $timestamp, $currentSlice));
        self::assertNull(TotpGenerator::verifyCode(self::RFC_SECRET_BASE32, $previousCode, $timestamp, $currentSlice));
        self::assertSame($currentSlice + 1, TotpGenerator::verifyCode(self::RFC_SECRET_BASE32, $nextCode, $timestamp, $currentSlice));
    }

    public function testVerifyCodeRejectsMalformedInputsAndHandlesZeroTimestamp(): void
    {
        self::assertNull(TotpGenerator::verifyCode(self::RFC_SECRET_BASE32, '12345', 1_234_567_890, null));
        self::assertNull(TotpGenerator::verifyCode(self::RFC_SECRET_BASE32, 'abcdef', 1_234_567_890, null));
        self::assertNull(TotpGenerator::verifyCode(self::RFC_SECRET_BASE32, '000000', 0, null));

        $sliceZeroCode = TotpGenerator::codeForSlice(self::RFC_SECRET_BASE32, 0);
        self::assertSame(0, TotpGenerator::verifyCode(self::RFC_SECRET_BASE32, $sliceZeroCode, 10, null));
    }

    public function testGenerateSecretAndFormatAndOtpAuthUri(): void
    {
        $secret = TotpGenerator::generateSecret();
        self::assertSame(32, strlen($secret));
        self::assertSame(20, strlen(Base32Codec::decode($secret)));

        $formatted = TotpGenerator::formatSecretForManualEntry($secret);
        self::assertSame(39, strlen($formatted));

        $uri = TotpGenerator::buildOtpAuthUri('KGA Einfahrgenehmigung', 'admin@example.test', $secret);
        self::assertStringStartsWith('otpauth://totp/KGA%20Einfahrgenehmigung:admin%40example.test?', $uri);
        self::assertStringContainsString('secret='.$secret, $uri);
        self::assertStringContainsString('issuer=KGA%20Einfahrgenehmigung', $uri);
        self::assertStringContainsString('algorithm=SHA1&digits=6&period=30', $uri);
    }

    public function testGuardExceptionsOnInvalidInputs(): void
    {
        try {
            TotpGenerator::currentSlice(-1);
            self::fail('Expected IdentityInvariantException for negative timestamp.');
        } catch (IdentityInvariantException) {
            // expected
        }

        try {
            TotpGenerator::codeForSlice(self::RFC_SECRET_BASE32, -1);
            self::fail('Expected IdentityInvariantException for negative slice.');
        } catch (IdentityInvariantException) {
            // expected
        }

        try {
            TotpGenerator::codeForSlice('', 1);
            self::fail('Expected IdentityInvariantException for empty secret.');
        } catch (IdentityInvariantException) {
            // expected
        }

        $this->expectException(IdentityInvariantException::class);
        TotpGenerator::buildOtpAuthUri('', 'user@example.test', self::RFC_SECRET_BASE32);
    }
}
