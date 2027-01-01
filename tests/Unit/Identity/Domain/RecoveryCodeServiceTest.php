<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Domain;

use App\Identity\Domain\IdentityInvariantException;
use App\Identity\Domain\RecoveryCodeService;
use PHPUnit\Framework\TestCase;

final class RecoveryCodeServiceTest extends TestCase
{
    public function testGenerateCodesProducesUniqueHumanReadableCodesWithoutAmbiguousChars(): void
    {
        $codes = RecoveryCodeService::generateCodes(8);

        self::assertCount(8, $codes);
        self::assertCount(8, array_unique($codes));

        foreach ($codes as $code) {
            self::assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}$/', $code);
        }
    }

    public function testHashVerifyAndConsumeEnforcesSingleUse(): void
    {
        $codes = ['ABCD-EFGH-JKLM', 'PQRS-TUVW-XY23'];
        $hashes = RecoveryCodeService::hashCodes($codes, 4);

        self::assertCount(2, $hashes);

        $remaining = RecoveryCodeService::verifyAndConsume('abcd efgh-jklm', $hashes);
        self::assertIsArray($remaining);
        self::assertCount(1, $remaining);

        // Reuse of the consumed code must fail.
        self::assertNull(RecoveryCodeService::verifyAndConsume('ABCD-EFGH-JKLM', $remaining));

        // Second code still works once.
        $afterSecond = RecoveryCodeService::verifyAndConsume('PQRSTUVWXY23', $remaining);
        self::assertSame([], $afterSecond);

        // Empty list or short/invalid code returns null.
        self::assertNull(RecoveryCodeService::verifyAndConsume('PQRSTUVWXY23', []));
        self::assertNull(RecoveryCodeService::verifyAndConsume('SHORT', $hashes));
        self::assertNull(RecoveryCodeService::verifyAndConsume('ZZZZ-ZZZZ-ZZZZ', $hashes));
    }

    public function testValidationGuardsRejectInvalidCountsAndCosts(): void
    {
        self::assertSame('ABCDEFGH', RecoveryCodeService::normalize(' abcd-efgh '));
        self::assertSame([], RecoveryCodeService::hashCodes(['   '], 4));

        try {
            RecoveryCodeService::generateCodes(0);
            self::fail('Expected IdentityInvariantException for count 0.');
        } catch (IdentityInvariantException) {
            // expected
        }

        try {
            RecoveryCodeService::generateCodes(21);
            self::fail('Expected IdentityInvariantException for count 21.');
        } catch (IdentityInvariantException) {
            // expected
        }

        try {
            RecoveryCodeService::hashCodes(['ABCD-EFGH-JKLM'], 3);
            self::fail('Expected IdentityInvariantException for bcrypt cost 3.');
        } catch (IdentityInvariantException) {
            // expected
        }

        $this->expectException(IdentityInvariantException::class);
        RecoveryCodeService::hashCodes(['ABCD-EFGH-JKLM'], 15);
    }
}
