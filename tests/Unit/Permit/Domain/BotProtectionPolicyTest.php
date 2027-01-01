<?php

declare(strict_types=1);

namespace App\Tests\Unit\Permit\Domain;

use App\Permit\Domain\BotProtectionPolicy;
use App\Permit\Domain\PermitDomainException;
use App\Tests\Support\MutableClock;
use PHPUnit\Framework\TestCase;

final class BotProtectionPolicyTest extends TestCase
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

    public function testConstructorGuardsInvalidArguments(): void
    {
        $this->expectException(PermitDomainException::class);
        new BotProtectionPolicy($this->clock, '   ');
    }

    public function testConstructorAllowsZeroMinSubmitSecondsAndUsesDefaultThree(): void
    {
        $defaultPolicy = new BotProtectionPolicy($this->clock, 'secret-key');
        self::assertSame(3, $defaultPolicy->minSubmitSeconds());

        $zeroPolicy = new BotProtectionPolicy($this->clock, 'secret-key', 0);
        self::assertSame(0, $zeroPolicy->minSubmitSeconds());

        $token = $zeroPolicy->issueFormToken();
        self::assertNull($zeroPolicy->verifyFormToken($token));
    }

    public function testConstructorRejectsNegativeMinSeconds(): void
    {
        $this->expectException(PermitDomainException::class);
        new BotProtectionPolicy($this->clock, 'secret-key', -1);
    }

    public function testConstructorRejectsMaxAgeLessOrEqualMinSeconds(): void
    {
        $this->expectException(PermitDomainException::class);
        new BotProtectionPolicy($this->clock, 'secret-key', 10, 10);
    }

    public function testHoneypotDetectsNonEmptyValuesOnly(): void
    {
        $policy = new BotProtectionPolicy($this->clock, 'secret-key', 3);

        self::assertFalse($policy->isHoneypotTriggered(null));
        self::assertFalse($policy->isHoneypotTriggered(''));
        self::assertFalse($policy->isHoneypotTriggered('   '));
        self::assertTrue($policy->isHoneypotTriggered('https://spam.example'));
        self::assertSame(3, $policy->minSubmitSeconds());
    }

    public function testIssueAndVerifyTokenLifecycleAndBoundaryTimes(): void
    {
        $base = new \DateTimeImmutable('2026-07-15T10:00:00+02:00');
        $this->clock->setNow($base);
        $policy = new BotProtectionPolicy($this->clock, 'secret-key', 3, 7200);

        $token = $policy->issueFormToken();

        // Missing & malformed tokens (including regex anchor boundaries)
        self::assertSame('missing_bot_token', $policy->verifyFormToken(null));
        self::assertSame('missing_bot_token', $policy->verifyFormToken('   '));
        self::assertSame('malformed_bot_token', $policy->verifyFormToken('invalid'));
        $validParts = explode('.', $token);
        self::assertSame('malformed_bot_token', $policy->verifyFormToken('x'.$validParts[0].'.'.$validParts[1].'.'.$validParts[2]));
        self::assertSame('malformed_bot_token', $policy->verifyFormToken($validParts[0].'x.'.$validParts[1].'.'.$validParts[2]));
        self::assertSame('malformed_bot_token', $policy->verifyFormToken($validParts[0].'.x'.$validParts[1].'.'.$validParts[2]));
        self::assertSame('malformed_bot_token', $policy->verifyFormToken($validParts[0].'.'.$validParts[1].'x.'.$validParts[2]));
        self::assertSame('malformed_bot_token', $policy->verifyFormToken($validParts[0].'.'.$validParts[1].'.x'.$validParts[2]));
        self::assertSame('malformed_bot_token', $policy->verifyFormToken($validParts[0].'.'.$validParts[1].'.'.$validParts[2].'x'));

        // Tampered HMAC
        $tampered = $validParts[0].'.'.$validParts[1].'.'.str_repeat('0', 64);
        self::assertSame('invalid_bot_token', $policy->verifyFormToken($tampered));

        // Wrong signing key
        $otherPolicy = new BotProtectionPolicy($this->clock, 'other-key', 3, 7200);
        self::assertSame('invalid_bot_token', $otherPolicy->verifyFormToken($token));

        // Too fast (0s and 2s)
        self::assertSame('min_submit_time', $policy->verifyFormToken($token));
        $this->clock->setNow($base->modify('+2 seconds'));
        self::assertSame('min_submit_time', $policy->verifyFormToken($token));

        // Exact minSubmitSeconds (3s) -> valid (also with surrounding whitespace)
        $this->clock->setNow($base->modify('+3 seconds'));
        self::assertNull($policy->verifyFormToken($token));
        self::assertNull($policy->verifyFormToken('  '.$token.'  '));

        // Exact maxAgeSeconds (7200s) -> valid
        $this->clock->setNow($base->modify('+7200 seconds'));
        self::assertNull($policy->verifyFormToken($token));

        // Expired (7201s) -> expired
        $this->clock->setNow($base->modify('+7201 seconds'));
        self::assertSame('expired_bot_token', $policy->verifyFormToken($token));

        // Future-issued token (clock rollback) -> expired
        $this->clock->setNow($base->modify('-1 second'));
        self::assertSame('expired_bot_token', $policy->verifyFormToken($token));

        // Explicit $now overrides clock in both issueFormToken() and verifyFormToken()
        $explicitIssuedAt = $base->modify('+1000 seconds');
        $explicitToken = $policy->issueFormToken($explicitIssuedAt);
        self::assertStringStartsWith($explicitIssuedAt->getTimestamp().'.', $explicitToken);
        self::assertSame('min_submit_time', $policy->verifyFormToken($explicitToken, $explicitIssuedAt->modify('+2 seconds')));
        self::assertNull($policy->verifyFormToken($explicitToken, $explicitIssuedAt->modify('+3 seconds')));
    }
}
