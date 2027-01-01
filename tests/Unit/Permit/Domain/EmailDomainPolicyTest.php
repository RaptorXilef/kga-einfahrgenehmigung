<?php

declare(strict_types=1);

namespace App\Tests\Unit\Permit\Domain;

use App\Permit\Domain\EmailDomainPolicy;
use App\Permit\Domain\PermitDomainException;
use PHPUnit\Framework\TestCase;

final class EmailDomainPolicyTest extends TestCase
{
    public function testNormalizesAndGeneratesParentSubdomainCandidates(): void
    {
        $policy = new EmailDomainPolicy();

        self::assertSame('sub.mailinator.com', $policy->normalizeDomain('  SUB.Mailinator.COM.  '));
        self::assertSame(
            ['a.sub.mailinator.com', 'sub.mailinator.com', 'mailinator.com'],
            $policy->candidateDomains('A.Sub.Mailinator.com'),
        );
        self::assertSame(['example.org'], $policy->candidateDomains('example.org'));
    }

    public function testRejectsInvalidDomains(): void
    {
        $policy = new EmailDomainPolicy();

        foreach (['', '   ', 'localhost', '!example.org', 'example.org!', '-example.org', 'example.org-', 'bad_domain!.example'] as $invalid) {
            $caught = false;
            try {
                $policy->normalizeDomain($invalid);
            } catch (PermitDomainException) {
                $caught = true;
            }
            self::assertTrue($caught, sprintf('Expected PermitDomainException for domain "%s".', $invalid));
        }
    }

    public function testBlocksBuiltinSyncedAndSubdomainsWhileExplicitAllowOverrides(): void
    {
        $policy = new EmailDomainPolicy();

        // Builtin exact & subdomain match
        self::assertTrue($policy->isBlocked('mailinator.com'));
        self::assertTrue($policy->isBlocked('sub.mailinator.com'));
        self::assertTrue($policy->isBlocked('deep.sub.10minutemail.com'));

        // Legitimate domain passes
        self::assertFalse($policy->isBlocked('verein-berlin.de'));

        // Synced / custom blocklist blocks exact & subdomain (normalizes whitespace, case, trailing dot)
        self::assertTrue($policy->isBlocked('burner.example', [], ['  BURNER.EXAMPLE.  ']));
        self::assertTrue($policy->isBlocked('x.burner.example', [], ['burner.example']));

        // Explicit admin allow overrides builtin and synced blocklists (normalizes whitespace, case, trailing dot)
        self::assertFalse($policy->isBlocked('mailinator.com', ['  MAILINATOR.COM.  '], ['mailinator.com']));
        self::assertFalse($policy->isBlocked('sub.mailinator.com', ['sub.mailinator.com'], ['mailinator.com']));
        self::assertFalse($policy->isBlocked('sub.burner.example', ['burner.example'], ['burner.example']));
    }
}
