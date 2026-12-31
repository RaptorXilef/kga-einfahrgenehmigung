<?php

declare(strict_types=1);

namespace App\Tests\Unit\SharedKernel\Domain;

use App\SharedKernel\Domain\PermitCode;
use PHPUnit\Framework\TestCase;

final class PermitCodeTest extends TestCase
{
    public function testTrimsAndUppercasesValidCode(): void
    {
        $code = PermitCode::fromString("  efg-2026-ab12 \n");

        self::assertSame('EFG-2026-AB12', $code->value());
        self::assertSame('EFG-2026-AB12', (string) $code);
    }

    public function testAcceptsMaximumAllowedLength(): void
    {
        $raw = str_repeat('a', PermitCode::MAX_LENGTH);
        $code = PermitCode::fromString($raw);

        self::assertSame(strtoupper($raw), $code->value());
    }

    public function testRejectsEmptyOrWhitespaceOnlyString(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Permit code must not be empty.');

        PermitCode::fromString("   \t\n ");
    }

    public function testRejectsCodeExceedingMaxLength(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Permit code must not exceed 50 characters.');

        PermitCode::fromString(str_repeat('X', PermitCode::MAX_LENGTH + 1));
    }

    public function testComparesEqualityByNormalizedValue(): void
    {
        $first = PermitCode::fromString(' kga-001 ');
        $second = PermitCode::fromString('KGA-001');
        $other = PermitCode::fromString('KGA-002');

        self::assertTrue($first->equals($second));
        self::assertFalse($first->equals($other));
    }
}
