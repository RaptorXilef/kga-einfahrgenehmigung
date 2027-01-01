<?php

declare(strict_types=1);

namespace App\Tests\Unit\SharedKernel\Domain;

use App\SharedKernel\Domain\MoneyCents;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoneyCentsTest extends TestCase
{
    public function testFromCentsZeroPredicatesAndFormatting(): void
    {
        $zero = MoneyCents::zero();
        self::assertSame(0, $zero->cents());
        self::assertTrue($zero->isZero());
        self::assertFalse($zero->isPositive());
        self::assertSame('0,00 EUR', $zero->toEuroFormatted());
        self::assertSame('0,00 EUR', (string) $zero);

        $fiveCents = MoneyCents::fromCents(5);
        self::assertSame('0,05 EUR', $fiveCents->toEuroFormatted());
        self::assertFalse($fiveCents->isZero());
        self::assertTrue($fiveCents->isPositive());

        $threeEuro = MoneyCents::fromCents(300);
        self::assertSame('3,00 EUR', $threeEuro->toEuroFormatted());

        $threeDigitEuro = MoneyCents::fromCents(99900);
        self::assertSame('999,00 EUR', $threeDigitEuro->toEuroFormatted());

        $large = MoneyCents::fromCents(123456);
        self::assertSame('1.234,56 EUR', $large->toEuroFormatted());

        $million = MoneyCents::fromCents(100000000);
        self::assertSame('1.000.000,00 EUR', $million->toEuroFormatted());
    }

    public function testFromCentsRejectsNegativeValue(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        MoneyCents::fromCents(-1);
    }

    #[DataProvider('provideValidEuroDecimalStrings')]
    public function testFromEuroDecimalStringParsesWithoutFloats(string $raw, int $expectedCents): void
    {
        $money = MoneyCents::fromEuroDecimalString($raw);

        self::assertSame($expectedCents, $money->cents());
    }

    /**
     * @return iterable<string, array{0: string, 1: int}>
     */
    public static function provideValidEuroDecimalStrings(): iterable
    {
        yield 'zero' => ['0', 0];
        yield 'integer euros' => ['3', 300];
        yield 'dot one decimal' => ['3.5', 350];
        yield 'dot two decimals' => ['3.50', 350];
        yield 'comma one decimal' => ['3,5', 350];
        yield 'comma two decimals' => ['3,50', 350];
        yield 'leading zeros' => ['003,05', 305];
        yield 'trailing EUR uppercase' => ['  3,50 EUR  ', 350];
        yield 'trailing eur lowercase' => ['3.50 eur', 350];
        yield 'german thousands with comma' => ['1.234,56', 123456];
        yield 'german thousands with one decimal' => ['1.234,5', 123450];
        yield 'german millions' => ['1.000.000,00', 100000000];
        yield 'many leading zeros stripped before overflow check' => ['000000000000000000000001,50', 150];
        yield 'exact PHP_INT_MAX cents' => [sprintf('%d,%02d', intdiv(PHP_INT_MAX, 100), PHP_INT_MAX % 100), PHP_INT_MAX];
    }

    #[DataProvider('provideInvalidEuroDecimalStrings')]
    public function testFromEuroDecimalStringRejectsInvalidInput(string $raw, string $expectedMessage): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);

        MoneyCents::fromEuroDecimalString($raw);
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function provideInvalidEuroDecimalStrings(): iterable
    {
        yield 'empty' => ['', 'Euro amount must not be empty.'];
        yield 'whitespace' => ['   ', 'Euro amount must not be empty.'];
        yield 'only currency' => ['EUR', 'Euro amount must not be empty.'];
        yield 'negative' => ['-3.50', 'Invalid euro decimal string format.'];
        yield 'three decimal places dot' => ['3.505', 'Invalid euro decimal string format.'];
        yield 'three decimal places comma' => ['3,505', 'Invalid euro decimal string format.'];
        yield 'ambiguous thousands without decimal' => ['1.234', 'Invalid euro decimal string format.'];
        yield 'EUR in middle' => ['10 EUR extra', 'Invalid euro decimal string format.'];
        yield 'thousands with leading junk' => ['abc1.234,56', 'Invalid euro decimal string format.'];
        yield 'thousands with trailing junk' => ['1.234,56abc', 'Invalid euro decimal string format.'];
        yield 'non numeric' => ['abc', 'Invalid euro decimal string format.'];
        yield 'double separator' => ['3..50', 'Invalid euro decimal string format.'];
        yield 'PHP_INT_MAX plus one cent' => [sprintf('%d,%02d', intdiv(PHP_INT_MAX, 100), (PHP_INT_MAX % 100) + 1), 'Euro amount exceeds maximum supported integer range.'];
        yield 'integer overflow' => ['99999999999999999999.00', 'Euro amount exceeds maximum supported integer range.'];
    }

    public function testAddSubtractAndEquals(): void
    {
        $a = MoneyCents::fromCents(350);
        $b = MoneyCents::fromCents(150);

        $sum = $a->add($b);
        self::assertSame(500, $sum->cents());
        self::assertTrue($sum->equals(MoneyCents::fromEuroDecimalString('5')));
        self::assertFalse($a->equals($b));

        $diff = $a->subtract($b);
        self::assertSame(200, $diff->cents());

        $zeroDiff = $a->subtract($a);
        self::assertTrue($zeroDiff->isZero());

        $exactMax = MoneyCents::fromCents(PHP_INT_MAX - 10)->add(MoneyCents::fromCents(10));
        self::assertSame(PHP_INT_MAX, $exactMax->cents());
    }

    public function testAddRejectsOverflow(): void
    {
        $max = MoneyCents::fromCents(PHP_INT_MAX);

        $this->expectException(\InvalidArgumentException::class);
        $max->add(MoneyCents::fromCents(1));
    }

    public function testSubtractRejectsUnderflow(): void
    {
        $a = MoneyCents::fromCents(100);
        $b = MoneyCents::fromCents(101);

        $this->expectException(\InvalidArgumentException::class);
        $a->subtract($b);
    }

    #[DataProvider('providePercentDiscounts')]
    public function testApplyPercentDiscountUsesDeterministicHalfUpRounding(int $cents, int $percent, int $expectedRemaining): void
    {
        $result = MoneyCents::fromCents($cents)->applyPercentDiscount($percent);

        self::assertSame($expectedRemaining, $result->cents());
    }

    /**
     * @return iterable<string, array{0: int, 1: int, 2: int}>
     */
    public static function providePercentDiscounts(): iterable
    {
        yield 'zero percent' => [350, 0, 350];
        yield 'hundred percent' => [350, 100, 0];
        yield 'zero amount' => [0, 25, 0];
        yield 'exact 10 percent' => [100, 10, 90];
        yield 'half-up rounding 10.5 -> 11 discount' => [105, 10, 94];
        yield 'below half 10.4 -> 10 discount' => [104, 10, 94];
        yield 'exact boundary 0.49 rounds down' => [49, 1, 49];
        yield 'half-up 50 percent of odd cents' => [333, 50, 166];
        yield '25 percent of 300' => [300, 25, 225];
    }

    #[DataProvider('provideInvalidDiscountPercents')]
    public function testApplyPercentDiscountRejectsOutOfRange(int $percent): void
    {
        $this->expectException(\InvalidArgumentException::class);

        MoneyCents::fromCents(100)->applyPercentDiscount($percent);
    }

    /**
     * @return iterable<string, array{0: int}>
     */
    public static function provideInvalidDiscountPercents(): iterable
    {
        yield 'negative' => [-1];
        yield 'over hundred' => [101];
    }
}
