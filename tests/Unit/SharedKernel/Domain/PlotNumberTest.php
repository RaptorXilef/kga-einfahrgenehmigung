<?php

declare(strict_types=1);

namespace App\Tests\Unit\SharedKernel\Domain;

use App\SharedKernel\Domain\PlotNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PlotNumberTest extends TestCase
{
    #[DataProvider('provideValidPlotStrings')]
    public function testParsesValidPlotsAndFormatsConsistently(
        string $raw,
        string $expectedDisplay,
        string $expectedNormalized,
        string $expectedLegacyPadded4,
    ): void {
        $plot = PlotNumber::fromString($raw);

        self::assertSame($expectedDisplay, $plot->toDisplay());
        self::assertSame($expectedNormalized, $plot->toNormalized());
        self::assertSame($expectedLegacyPadded4, $plot->toLegacyPadded4());
        self::assertSame($expectedDisplay, (string) $plot);
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2: string, 3: string}>
     */
    public static function provideValidPlotStrings(): iterable
    {
        yield 'single digit' => ['1', '1', '1', '0001'];
        yield 'leading zeros stripped' => ['  0020  ', '20', '20', '0020'];
        yield 'four digit max default' => ['9999', '9999', '9999', '9999'];
        yield 'sub-plot uppercase letter normalized lowercase' => ['12A', '12a', '12a', '12a'];
        yield 'sub-plot with leading zeros' => ['0012a', '12a', '12a', '12a'];
        yield 'sub-plot slash notation' => ['42/1', '42/1', '42/1', '42/1'];
        yield 'sub-plot slash leading zeros' => ['0042/01', '42/1', '42/1', '42/1'];
        yield 'sub-plot slash max sub' => ['42/999', '42/999', '42/999', '42/999'];
        yield 'exact max length 16 chars' => ['0000000000000001', '1', '1', '0001'];
    }

    public function testFromIntAndCustomMaxPlotNumber(): void
    {
        $minPlot = PlotNumber::fromInt(1, 1);
        self::assertSame('1', $minPlot->toNormalized());
        self::assertSame('1', PlotNumber::fromString('1', 1)->toNormalized());
        self::assertSame('9999', PlotNumber::fromInt(9999)->toNormalized());

        $plot = PlotNumber::fromInt(20);
        self::assertSame('20', $plot->toDisplay());
        self::assertSame('20', $plot->toNormalized());
        self::assertSame('0020', $plot->toLegacyPadded4());

        $customMax = PlotNumber::fromString('50', 50);
        self::assertSame('50', $customMax->toNormalized());

        $largePlot = PlotNumber::fromInt(10000, 15000);
        self::assertSame('10000', $largePlot->toLegacyPadded4());
    }

    public function testEqualityComparesNormalizedValue(): void
    {
        $a = PlotNumber::fromString('0020');
        $b = PlotNumber::fromInt(20);
        $c = PlotNumber::fromString('12A');
        $d = PlotNumber::fromString('12a');

        self::assertTrue($a->equals($b));
        self::assertTrue($c->equals($d));
        self::assertFalse($a->equals($c));
    }

    #[DataProvider('provideInvalidPlotStrings')]
    public function testRejectsInvalidZeroAndNegativePlotStrings(string $raw, string $expectedMessage, int $maxPlotNumber = PlotNumber::DEFAULT_MAX_PLOT_NUMBER): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);

        PlotNumber::fromString($raw, $maxPlotNumber);
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2?: int}>
     */
    public static function provideInvalidPlotStrings(): iterable
    {
        yield 'empty' => ['', 'Plot number must not be empty.'];
        yield 'whitespace' => ['   ', 'Plot number must not be empty.'];
        yield 'zero' => ['0', 'Plot number must be between 1 and 9999.'];
        yield 'padded zero' => ['0000', 'Plot number must be between 1 and 9999.'];
        yield 'negative' => ['-5', 'Plot number format is invalid.'];
        yield 'above default max' => ['10000', 'Plot number must be between 1 and 9999.'];
        yield 'above custom max' => ['51', 'Plot number must be between 1 and 50.', 50];
        yield 'zero max plot number' => ['1', 'Max plot number must be at least 1.', 0];
        yield 'control char' => ["12\n3", 'Plot number must not contain control characters.'];
        yield 'too long' => ['00000000000000001', 'Plot number must not exceed 16 characters.'];
        yield 'space inside' => ['12 a', 'Plot number format is invalid.'];
        yield 'leading letter before subplot' => ['x12a', 'Plot number format is invalid.'];
        yield 'two suffix letters' => ['12ab', 'Plot number format is invalid.'];
        yield 'zero base with letter' => ['0a', 'Plot number must be between 1 and 9999.'];
        yield 'zero base with slash' => ['0/1', 'Plot number must be between 1 and 9999.'];
        yield 'zero subplot after slash' => ['42/0', 'Plot number must be between 1 and 999.'];
        yield 'subplot above 999' => ['42/1000', 'Plot number must be between 1 and 999.'];
        yield 'double slash' => ['42/1/2', 'Plot number format is invalid.'];
        yield 'letters only' => ['abc', 'Plot number format is invalid.'];
    }

    #[DataProvider('provideInvalidPlotInts')]
    public function testFromIntRejectsZeroNegativeAndOutOfRange(int $value, string $expectedMessage, int $maxPlotNumber = PlotNumber::DEFAULT_MAX_PLOT_NUMBER): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);

        PlotNumber::fromInt($value, $maxPlotNumber);
    }

    /**
     * @return iterable<string, array{0: int, 1: string, 2?: int}>
     */
    public static function provideInvalidPlotInts(): iterable
    {
        yield 'zero' => [0, 'Plot number must be between 1 and 9999.'];
        yield 'negative' => [-1, 'Plot number must be between 1 and 9999.'];
        yield 'above default max' => [10000, 'Plot number must be between 1 and 9999.'];
        yield 'above custom max' => [51, 'Plot number must be between 1 and 50.', 50];
        yield 'invalid max' => [1, 'Max plot number must be at least 1.', 0];
    }
}
