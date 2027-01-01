<?php

declare(strict_types=1);

namespace App\Tests\Unit\Permit\Domain;

use App\Permit\Domain\PermitDomainException;
use App\Permit\Domain\ProofOfWorkChallenge;
use App\Tests\Support\MutableClock;
use PHPUnit\Framework\TestCase;

final class ProofOfWorkChallengeTest extends TestCase
{
    private MutableClock $clock;

    protected function setUp(): void
    {
        $this->clock = new MutableClock();
        $this->clock->setNow(new \DateTimeImmutable('2026-07-15T10:00:00+02:00'));
    }

    protected function tearDown(): void
    {
        $this->clock->reset();
    }

    public function testConstructorRejectsEmptySigningKey(): void
    {
        $this->expectException(PermitDomainException::class);
        new ProofOfWorkChallenge($this->clock, '   ');
    }

    public function testIssueValidatesDifficultyAndTtl(): void
    {
        $pow = new ProofOfWorkChallenge($this->clock, 'test-secret');

        $min = $pow->issue(1, 1);
        self::assertSame(1, $min['difficulty']);
        $max = $pow->issue(24, 1);
        self::assertSame(24, $max['difficulty']);

        try {
            $pow->issue(0);
            self::fail('Expected exception for difficulty 0.');
        } catch (PermitDomainException) {
            self::addToAssertionCount(1);
        }

        try {
            $pow->issue(25);
            self::fail('Expected exception for difficulty 25.');
        } catch (PermitDomainException) {
            self::addToAssertionCount(1);
        }

        $this->expectException(PermitDomainException::class);
        $pow->issue(8, 0);
    }

    public function testCountLeadingZeroBitsMatchesExactBitBoundaries(): void
    {
        self::assertSame(0, ProofOfWorkChallenge::countLeadingZeroBits("\x80\x00"));
        self::assertSame(1, ProofOfWorkChallenge::countLeadingZeroBits("\x40\x00"));
        self::assertSame(7, ProofOfWorkChallenge::countLeadingZeroBits("\x01"));
        self::assertSame(8, ProofOfWorkChallenge::countLeadingZeroBits("\x00"));
        self::assertSame(8, ProofOfWorkChallenge::countLeadingZeroBits("\x00\x80"));
        self::assertSame(12, ProofOfWorkChallenge::countLeadingZeroBits("\x00\x0F"));
        self::assertSame(15, ProofOfWorkChallenge::countLeadingZeroBits("\x00\x01"));
        self::assertSame(16, ProofOfWorkChallenge::countLeadingZeroBits("\x00\x00\xFF"));
        self::assertSame(24, ProofOfWorkChallenge::countLeadingZeroBits("\x00\x00\x00"));
    }

    public function testIssueSolveVerifyAndRejectionCases(): void
    {
        $base = new \DateTimeImmutable('2026-07-15T10:00:00+02:00');
        $this->clock->setNow($base);
        $pow = new ProofOfWorkChallenge($this->clock, 'pow-secret-key');

        $issued = $pow->issue(8, 600);
        self::assertSame(8, $issued['difficulty']);
        self::assertSame($base->getTimestamp() + 600, $issued['expiresAt']);

        // Pin exact HMAC domain prefix and payload format
        $expectedPayload = sprintf('%s|%d|%d', $issued['salt'], $issued['expiresAt'], $issued['difficulty']);
        $expectedSignature = hash_hmac('sha256', 'kga-pow:'.$expectedPayload, 'pow-secret-key');
        self::assertSame($expectedPayload.'|'.$expectedSignature, $issued['challenge']);

        // Find a nonce whose SHA-256 digest has EXACTLY 8 leading zero bits (byte 0 = 0x00, byte 1 >= 0x80)
        $exactNonce = null;
        for ($i = 0; $i < 10_000; ++$i) {
            $candidate = (string) $i;
            $digest = hash('sha256', $issued['salt'].':'.$candidate, true);
            if (ProofOfWorkChallenge::countLeadingZeroBits($digest) === 8) {
                $exactNonce = $candidate;
                break;
            }
        }
        self::assertNotNull($exactNonce);
        self::assertNull($pow->verify($issued['challenge'], $exactNonce, 8));
        self::assertNull($pow->verify('  '.$issued['challenge'].'  ', '  '.$exactNonce.'  ', 8));

        // Exact expiry boundary is still valid; 1s later expires
        $this->clock->setNow($base->modify('+600 seconds'));
        self::assertNull($pow->verify($issued['challenge'], $exactNonce, 8));
        $this->clock->setNow($base->modify('+601 seconds'));
        self::assertSame('pow_expired', $pow->verify($issued['challenge'], $exactNonce, 8));

        // Explicit $now overrides clock in both issue() and verify()
        $explicitBase = $base->modify('+2000 seconds');
        $explicitIssued = $pow->issue(1, 30, $explicitBase);
        self::assertSame($explicitBase->getTimestamp() + 30, $explicitIssued['expiresAt']);
        $explicitNonce = ProofOfWorkChallenge::solve($explicitIssued['salt'], 1);
        self::assertNull($pow->verify($explicitIssued['challenge'], $explicitNonce, 1, $explicitBase->modify('+30 seconds')));
        self::assertSame('pow_expired', $pow->verify($explicitIssued['challenge'], $explicitNonce, 1, $explicitBase->modify('+31 seconds')));

        $this->clock->setNow($base);
        // Boundary difficulty 24 accepted as validly formed (fails only on solution, not insufficient_pow_difficulty)
        $maxIssued = $pow->issue(24, 600);
        self::assertSame('invalid_pow_solution', $pow->verify($maxIssued['challenge'], '0', 24));

        // Missing & malformed inputs (including whitespace-only, exact nonce length 64, and regex anchors)
        self::assertSame('missing_pow', $pow->verify(null, $exactNonce, 8));
        self::assertSame('missing_pow', $pow->verify('   ', $exactNonce, 8));
        self::assertSame('missing_pow', $pow->verify($issued['challenge'], '', 8));
        self::assertSame('missing_pow', $pow->verify($issued['challenge'], '   ', 8));
        self::assertSame('invalid_pow_solution', $pow->verify($issued['challenge'], str_repeat('z', 64), 8));
        self::assertSame('malformed_pow', $pow->verify($issued['challenge'], str_repeat('1', 65), 8));
        self::assertSame('malformed_pow', $pow->verify('broken|challenge', $exactNonce, 8));
        $parts = explode('|', $issued['challenge']);
        self::assertSame('malformed_pow', $pow->verify('x'.$parts[0].'|'.$parts[1].'|'.$parts[2].'|'.$parts[3], $exactNonce, 8));
        self::assertSame('malformed_pow', $pow->verify($parts[0].'x|'.$parts[1].'|'.$parts[2].'|'.$parts[3], $exactNonce, 8));
        self::assertSame('malformed_pow', $pow->verify($parts[0].'|x'.$parts[1].'|'.$parts[2].'|'.$parts[3], $exactNonce, 8));
        self::assertSame('malformed_pow', $pow->verify($parts[0].'|'.$parts[1].'x|'.$parts[2].'|'.$parts[3], $exactNonce, 8));
        self::assertSame('malformed_pow', $pow->verify($parts[0].'|'.$parts[1].'|x'.$parts[2].'|'.$parts[3], $exactNonce, 8));
        self::assertSame('malformed_pow', $pow->verify($parts[0].'|'.$parts[1].'|'.$parts[2].'x|'.$parts[3], $exactNonce, 8));
        self::assertSame('malformed_pow', $pow->verify($parts[0].'|'.$parts[1].'|'.$parts[2].'|x'.$parts[3], $exactNonce, 8));
        self::assertSame('malformed_pow', $pow->verify($parts[0].'|'.$parts[1].'|'.$parts[2].'|'.$parts[3].'x', $exactNonce, 8));

        // Tampered signature
        $tampered = sprintf('%s|%s|%s|%s', $parts[0], $parts[1], $parts[2], str_repeat('0', 64));
        self::assertSame('invalid_pow_signature', $pow->verify($tampered, $exactNonce, 8));

        // Higher required difficulty rejected
        self::assertSame('insufficient_pow_difficulty', $pow->verify($issued['challenge'], $exactNonce, 12));

        // Wrong solution nonce
        $wrongNonce = $exactNonce.'-invalid-suffix-attempt';
        if (ProofOfWorkChallenge::countLeadingZeroBits(hash('sha256', $issued['salt'].':'.$wrongNonce, true)) >= 8) {
            $wrongNonce .= '-extra';
        }
        self::assertSame('invalid_pow_solution', $pow->verify($issued['challenge'], $wrongNonce, 8));

        // Replay key is deterministic and matches exact SHA-256 hash
        $replayKey = $pow->replayKey($issued['challenge']);
        self::assertSame('pow_used_'.hash('sha256', $issued['challenge']), $replayKey);
        self::assertSame($replayKey, $pow->replayKey('  '.$issued['challenge'].'  '));
    }

    public function testSolveStartsAtZeroHonorsExactBitsAndBounds(): void
    {
        // Find a salt where nonce "-1" matches >= 1 zero bit, nonce "0" does NOT, and nonce "1" matches EXACTLY 1 zero bit
        $salt = null;
        for ($i = 0; $i < 10_000; ++$i) {
            $candidateSalt = 'test-salt-'.$i;
            $bitsNeg1 = ProofOfWorkChallenge::countLeadingZeroBits(hash('sha256', $candidateSalt.':-1', true));
            $bits0 = ProofOfWorkChallenge::countLeadingZeroBits(hash('sha256', $candidateSalt.':0', true));
            $bits1 = ProofOfWorkChallenge::countLeadingZeroBits(hash('sha256', $candidateSalt.':1', true));
            if ($bitsNeg1 >= 1 && $bits0 === 0 && $bits1 === 1) {
                $salt = $candidateSalt;
                break;
            }
        }
        self::assertNotNull($salt);

        // Must skip -1, fail when maxIterations=1 (only checks nonce 0), and return "1" with maxIterations=2
        try {
            ProofOfWorkChallenge::solve($salt, 1, 1);
            self::fail('Expected PermitDomainException when only nonce 0 is tried.');
        } catch (PermitDomainException) {
            self::addToAssertionCount(1);
        }

        self::assertSame('1', ProofOfWorkChallenge::solve($salt, 1, 2));
    }

    public function testSolveThrowsWhenIterationsExhaustedOrInvalidDifficulty(): void
    {
        try {
            ProofOfWorkChallenge::solve('deadbeef', 0);
            self::fail('Expected exception for invalid difficulty.');
        } catch (PermitDomainException) {
            self::addToAssertionCount(1);
        }

        try {
            ProofOfWorkChallenge::solve('deadbeef', 25);
            self::fail('Expected exception for difficulty > 24.');
        } catch (PermitDomainException) {
            self::addToAssertionCount(1);
        }

        $this->expectException(PermitDomainException::class);
        ProofOfWorkChallenge::solve('deadbeef', 24, 1);
    }
}
