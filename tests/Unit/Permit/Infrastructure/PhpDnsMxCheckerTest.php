<?php

declare(strict_types=1);

namespace App\Tests\Unit\Permit\Infrastructure;

use App\Permit\Infrastructure\AntiSpam\PhpDnsMxChecker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class PhpDnsMxCheckerTest extends TestCase
{
    public function testReturnsTrueImmediatelyWhenDisabled(): void
    {
        $called = false;
        $checker = new PhpDnsMxChecker(
            new ArrayAdapter(),
            false,
            static function () use (&$called): array {
                $called = true;

                return [];
            },
        );

        self::assertTrue($checker->hasValidMailHost('nonexistent.invalid'));
        self::assertFalse($called);
    }

    public function testAcceptsValidMxAndCachesResult(): void
    {
        $calls = 0;
        $checker = new PhpDnsMxChecker(
            new ArrayAdapter(),
            true,
            static function (string $domain, int $type) use (&$calls): array {
                ++$calls;
                self::assertSame('example.org', $domain);
                self::assertSame(DNS_MX, $type);

                return [['pri' => 10, 'target' => 'mail.example.org']];
            },
        );

        self::assertTrue($checker->hasValidMailHost('example.org'));
        self::assertTrue($checker->hasValidMailHost('EXAMPLE.ORG.'));
        self::assertSame(1, $calls);
    }

    public function testRejectsRfc7505NullMx(): void
    {
        $checker = new PhpDnsMxChecker(
            new ArrayAdapter(),
            true,
            static fn (): array => [['pri' => 0, 'target' => '.']],
        );

        self::assertFalse($checker->hasValidMailHost('nomail.example'));
    }

    public function testFallsBackToAddressRecordsWhenNoMxExists(): void
    {
        $checkerWithIp = new PhpDnsMxChecker(
            new ArrayAdapter(),
            true,
            static fn (string $domain, int $type): array => $type === DNS_MX ? [] : [['ip' => '203.0.113.10']],
        );
        self::assertTrue($checkerWithIp->hasValidMailHost('a-only.example'));

        $checkerWithoutIp = new PhpDnsMxChecker(
            new ArrayAdapter(),
            true,
            static fn (): array => [],
        );
        self::assertFalse($checkerWithoutIp->hasValidMailHost('nxdomain.invalid'));
    }

    public function testFailsSafeOnTransientDnsFailure(): void
    {
        $checker = new PhpDnsMxChecker(
            new ArrayAdapter(),
            true,
            static fn (): false => false,
        );

        self::assertTrue($checker->hasValidMailHost('transient-error.example'));
    }
}
