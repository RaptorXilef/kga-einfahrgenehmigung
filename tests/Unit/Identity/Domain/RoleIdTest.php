<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Domain;

use App\Identity\Domain\IdentityInvariantException;
use App\Identity\Domain\RoleId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RoleIdTest extends TestCase
{
    public function testFromStringAcceptsValidRoleIds(): void
    {
        self::assertSame('role_admin', RoleId::fromString('  role_admin  ')->value);
        self::assertSame('ab', RoleId::fromString('ab')->value);
        self::assertSame('role-custom_12', RoleId::fromString('role-custom_12')->value);
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function invalidRoleIdProvider(): iterable
    {
        yield 'spaces and exclamation' => ['Invalid Role!'];
        yield 'single character' => ['a'];
        yield 'invalid prefix' => ['!role_admin'];
        yield 'invalid suffix' => ['role_admin!'];
        yield 'leading hyphen' => ['-role'];
        yield 'inner space' => ['role admin'];
    }

    #[DataProvider('invalidRoleIdProvider')]
    public function testFromStringRejectsInvalidRoleId(string $invalid): void
    {
        $this->expectException(IdentityInvariantException::class);
        RoleId::fromString($invalid);
    }

    public function testGenerateFromHexProducesPrefixedRoleId(): void
    {
        $roleId = RoleId::generateFromHex('  A1B2C3D4  ');
        self::assertSame('role_a1b2c3d4', $roleId->value);
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function invalidHexProvider(): iterable
    {
        yield 'non hex chars' => ['xyz123'];
        yield 'invalid prefix' => ['!a1b2c3d4'];
        yield 'invalid suffix' => ['a1b2c3d4!'];
        yield 'too short' => ['1234567'];
    }

    #[DataProvider('invalidHexProvider')]
    public function testGenerateFromHexRejectsShortOrNonHexInput(string $invalid): void
    {
        $this->expectException(IdentityInvariantException::class);
        RoleId::generateFromHex($invalid);
    }
}
