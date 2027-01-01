<?php

declare(strict_types=1);

namespace App\Tests\Unit\SharedKernel\Domain;

use App\SharedKernel\Domain\EmailAddress;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmailAddressTest extends TestCase
{
    public function testTrimsLowercasesAndExtractsDomain(): void
    {
        $email = EmailAddress::fromString('  Max.Mustermann@Example.DE  ');

        self::assertSame('max.mustermann@example.de', $email->toString());
        self::assertSame('max.mustermann@example.de', (string) $email);
        self::assertSame('example.de', $email->domain());
    }

    public function testComparesEqualityAfterNormalization(): void
    {
        $a = EmailAddress::fromString('Vorstand@KGA-Verein.de');
        $b = EmailAddress::fromString(' vorstand@kga-verein.de ');
        $c = EmailAddress::fromString('other@kga-verein.de');

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }

    public function testAcceptsMaximumAllowedLength(): void
    {
        $localPart = str_repeat('a', 60);
        $suffix = '.example.com';
        $subDomain = str_repeat('b', 50).'.'.str_repeat('c', EmailAddress::MAX_LENGTH - strlen($localPart) - 1 - 50 - 1 - strlen($suffix));
        $address = $localPart.'@'.$subDomain.$suffix;

        $email = EmailAddress::fromString($address);
        self::assertSame($address, $email->toString());
    }

    #[DataProvider('provideInvalidEmails')]
    public function testRejectsInvalidEmails(string $raw, string $expectedMessage): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);

        EmailAddress::fromString($raw);
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function provideInvalidEmails(): iterable
    {
        yield 'empty' => ['', 'Email address must not be empty.'];
        yield 'whitespace' => ['   ', 'Email address must not be empty.'];
        yield 'control char inside' => ["user\nname@example.de", 'Email address must not contain control characters.'];
        yield 'missing at sign' => ['invalid-email', 'Email address format is invalid.'];
        yield 'missing domain' => ['user@', 'Email address format is invalid.'];
        yield 'missing local part' => ['@example.de', 'Email address format is invalid.'];
        yield 'space inside' => ['user name@example.de', 'Email address format is invalid.'];
        yield 'exceeds max length' => [str_repeat('a', 60).'@'.str_repeat('b', 60).'.'.str_repeat('c', 56).'.de', 'Email address must not exceed 180 characters.'];
    }
}
