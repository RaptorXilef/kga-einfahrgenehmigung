<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Domain;

use App\Identity\Domain\IdentityInvariantException;
use App\Identity\Domain\Username;
use PHPUnit\Framework\TestCase;

final class UsernameTest extends TestCase
{
    public function testValidUsernameIsTrimmedAndNormalized(): void
    {
        $username = Username::fromString('  Vorstand.Admin_01@KGA-Nord  ');

        self::assertSame('Vorstand.Admin_01@KGA-Nord', $username->value);
        self::assertSame('vorstand.admin_01@kga-nord', $username->normalized);
    }

    public function testBoundaryLengthsAreAccepted(): void
    {
        $min = Username::fromString('Ab');
        self::assertSame('Ab', $min->value);
        self::assertSame('ab', $min->normalized);

        $maxRaw = str_repeat('a', 80);
        $max = Username::fromString($maxRaw);
        self::assertSame($maxRaw, $max->value);
    }

    public function testRejectsTooShortUsername(): void
    {
        $this->expectException(IdentityInvariantException::class);
        Username::fromString('a');
    }

    public function testRejectsTooLongUsername(): void
    {
        $this->expectException(IdentityInvariantException::class);
        Username::fromString(str_repeat('a', 81));
    }

    public function testRejectsInvalidCharacters(): void
    {
        $this->expectException(IdentityInvariantException::class);
        Username::fromString('admin user!');
    }

    public function testNormalizeHandlesUnicodeCaseFolding(): void
    {
        self::assertSame('pruefer', Username::normalize('  PRUEFER  '));
        self::assertSame('äöü', Username::normalize(' ÄÖÜ '));
    }
}
