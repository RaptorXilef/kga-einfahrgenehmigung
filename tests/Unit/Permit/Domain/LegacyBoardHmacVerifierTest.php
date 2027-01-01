<?php

declare(strict_types=1);

namespace App\Tests\Unit\Permit\Domain;

use App\Permit\Domain\LegacyBoardHmacVerifier;
use App\Permit\Domain\PermitDomainException;
use App\SharedKernel\Domain\PermitCode;
use PHPUnit\Framework\TestCase;

final class LegacyBoardHmacVerifierTest extends TestCase
{
    public function testReturnsFalseUnconditionallyWhenDisabledOrSecretEmpty(): void
    {
        $code = PermitCode::fromString('ZM-ABCD2345');
        $validToken = hash_hmac('sha256', $code->value(), 'legacy-secret');

        $disabled = new LegacyBoardHmacVerifier(false, 'legacy-secret');
        self::assertFalse($disabled->isEnabled());
        self::assertFalse($disabled->verify($code, $validToken));

        $emptySecret = new LegacyBoardHmacVerifier(true, '');
        self::assertFalse($emptySecret->isEnabled());
        self::assertFalse($emptySecret->verify($code, $validToken));
    }

    public function testVerifiesConstantTimeHmacWhenEnabled(): void
    {
        $code = PermitCode::fromString('ZM-ABCD2345');
        $otherCode = PermitCode::fromString('ZM-WXYZ6789');
        $verifier = new LegacyBoardHmacVerifier(true, 'legacy-board-secret');

        self::assertTrue($verifier->isEnabled());

        $token = $verifier->computeToken($code);
        self::assertTrue($verifier->verify($code, $token));
        self::assertTrue($verifier->verify($code, strtoupper($token)));
        self::assertTrue($verifier->verify($code, '  '.$token.'  '));
        self::assertFalse($verifier->verify($otherCode, $token));
        self::assertFalse($verifier->verify($code, null));
        self::assertFalse($verifier->verify($code, ''));
        self::assertFalse($verifier->verify($code, '   '));
        self::assertFalse($verifier->verify($code, 'not-a-hex-token'));
        self::assertFalse($verifier->verify($code, 'x'.$token));
        self::assertFalse($verifier->verify($code, $token.'x'));
        self::assertFalse($verifier->verify($code, str_repeat('a', 63)));
        self::assertFalse($verifier->verify($code, str_repeat('a', 65)));
        self::assertFalse($verifier->verify($code, str_repeat('0', 64)));
    }

    public function testComputeTokenThrowsWhenDisabled(): void
    {
        $verifier = new LegacyBoardHmacVerifier(false, 'legacy-secret');

        $this->expectException(PermitDomainException::class);
        $verifier->computeToken(PermitCode::fromString('ZM-ABCD2345'));
    }
}
