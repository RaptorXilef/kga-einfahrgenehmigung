<?php

declare(strict_types=1);

namespace App\Tests\Unit\SharedKernel\Domain;

use App\SharedKernel\Domain\VoucherCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VoucherCodeTest extends TestCase
{
    public function testTrimsUppercasesAndComparesEquality(): void
    {
        $first = VoucherCode::fromString('  kga-2026_ab12  ');
        $second = VoucherCode::fromString('KGA-2026_AB12');
        $other = VoucherCode::fromString('SOMMER10');

        self::assertSame('KGA-2026_AB12', $first->value());
        self::assertSame('KGA-2026_AB12', (string) $first);
        self::assertTrue($first->equals($second));
        self::assertFalse($first->equals($other));
    }

    public function testAcceptsMinAndMaxLengths(): void
    {
        $min = VoucherCode::fromString('abc');
        self::assertSame('ABC', $min->value());

        $rawMax = str_repeat('a', VoucherCode::MAX_LENGTH);
        $max = VoucherCode::fromString($rawMax);
        self::assertSame(strtoupper($rawMax), $max->value());
    }

    #[DataProvider('provideInvalidVoucherCodes')]
    public function testRejectsInvalidVoucherCodes(string $raw, string $expectedMessage): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);

        VoucherCode::fromString($raw);
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function provideInvalidVoucherCodes(): iterable
    {
        yield 'empty' => ['', 'Voucher code must not be empty.'];
        yield 'whitespace' => ['   ', 'Voucher code must not be empty.'];
        yield 'too short 2 chars' => ['AB', 'Voucher code must be between 3 and 50 characters long.'];
        yield 'too long 51 chars' => [str_repeat('A', VoucherCode::MAX_LENGTH + 1), 'Voucher code must be between 3 and 50 characters long.'];
        yield 'control char' => ["KGA\n2026", 'Voucher code must not contain control characters.'];
        yield 'starts with hyphen' => ['-KGA2026', 'Voucher code contains invalid characters.'];
        yield 'starts with underscore' => ['_KGA2026', 'Voucher code contains invalid characters.'];
        yield 'contains space' => ['KGA 2026', 'Voucher code contains invalid characters.'];
        yield 'contains special char' => ['KGA$2026', 'Voucher code contains invalid characters.'];
    }
}
