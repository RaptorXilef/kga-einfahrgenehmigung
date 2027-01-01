<?php

declare(strict_types=1);

namespace App\Tests\Unit\SharedKernel\Infrastructure\Crypto;

use App\Contracts\Crypto\CryptoException;
use App\SharedKernel\Infrastructure\Crypto\HmacBlindIndexService;
use PHPUnit\Framework\TestCase;

final class HmacBlindIndexServiceTest extends TestCase
{
    private const string KEY_A = '000102030405060708090a0b0c0d0e0f101112131415161718191a1b1c1d1e1f';
    private const string KEY_B = '1f1e1d1c1b1a191817161514131211100f0e0d0c0b0a09080706050403020100';
    private const string DEDICATED_KEY = 'ffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffff';

    public function testComputesDeterministicDomainSeparated64HexHash(): void
    {
        $service = new HmacBlindIndexService(self::KEY_A);

        $hash1 = $service->compute('license_plate', 'BAB123E');
        $hash2 = $service->compute('license_plate', 'BAB123E');
        $differentContext = $service->compute('email', 'BAB123E');
        $differentValue = $service->compute('license_plate', 'BARAB123');

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $hash1);
        self::assertSame($hash1, $hash2);
        self::assertNotSame($hash1, $differentContext);
        self::assertNotSame($hash1, $differentValue);

        // Domain framing prevents context/value boundary collisions ("ab"+"c" vs "a"+"bc").
        self::assertNotSame(
            $service->compute('ab', 'c'),
            $service->compute('a', 'bc'),
        );
    }

    public function testUsesHkdfSubkeyDifferentFromRawMasterKey(): void
    {
        $service = new HmacBlindIndexService(self::KEY_A);
        $rawMasterKey = hex2bin(self::KEY_A);
        self::assertIsString($rawMasterKey);

        $computed = $service->compute('license_plate', 'BAB123E');
        $naiveMasterHmac = hash_hmac('sha256', "13:license_plate\0BAB123E", $rawMasterKey);

        self::assertNotSame($naiveMasterHmac, $computed);
    }

    public function testDedicatedBlindIndexKeyOverridesHkdfMasterKeyDerivation(): void
    {
        $derivedService = new HmacBlindIndexService(self::KEY_A);
        $dedicatedService = new HmacBlindIndexService(self::KEY_A, '', self::DEDICATED_KEY);

        $derivedHash = $derivedService->compute('license_plate', 'BAB123E');
        $dedicatedHash = $dedicatedService->compute('license_plate', 'BAB123E');

        self::assertNotSame($derivedHash, $dedicatedHash);
        self::assertTrue($dedicatedService->matches('license_plate', 'BAB123E', $dedicatedHash));
        self::assertFalse($dedicatedService->matches('license_plate', 'BAB123E', $derivedHash));
    }

    public function testComputeAllForLookupSupportsSeamlessKeyRotation(): void
    {
        $oldService = new HmacBlindIndexService(self::KEY_A);
        $oldHash = $oldService->compute('license_plate', 'BAB123E');

        $rotatedService = new HmacBlindIndexService(self::KEY_B, self::KEY_A);
        $newHash = $rotatedService->compute('license_plate', 'BAB123E');

        self::assertNotSame($oldHash, $newHash);

        $lookupHashes = $rotatedService->computeAllForLookup('license_plate', 'BAB123E');
        self::assertSame([$newHash, $oldHash], $lookupHashes);

        self::assertTrue($rotatedService->matches('license_plate', 'BAB123E', $newHash));
        self::assertTrue($rotatedService->matches('license_plate', 'BAB123E', $oldHash));
        self::assertFalse($rotatedService->matches('license_plate', 'BAB123E', str_repeat('0', 64)));
    }

    public function testRejectsEmptyContextAndInvalidKeys(): void
    {
        $service = new HmacBlindIndexService(self::KEY_A);
        try {
            $service->compute('   ', 'BAB123E');
            self::fail('Expected CryptoException for empty context.');
        } catch (CryptoException) {
            // expected
        }

        $badBlindKeyService = new HmacBlindIndexService(self::KEY_A, '', 'invalid-key');
        $this->expectException(CryptoException::class);
        $badBlindKeyService->compute('license_plate', 'BAB123E');
    }
}
