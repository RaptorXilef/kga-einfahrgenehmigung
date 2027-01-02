<?php

declare(strict_types=1);

namespace App\Tests\Unit\Reporting\Domain;

use App\Reporting\Domain\CsvFormulaSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CsvFormulaSanitizerTest extends TestCase
{
    #[DataProvider('dangerousPayloadProvider')]
    public function testNeutralizesLeadingAndWhitespacePrefixedFormulas(string $input): void
    {
        $sanitizer = new CsvFormulaSanitizer();

        self::assertSame("'".$input, $sanitizer->sanitize($input));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function dangerousPayloadProvider(): iterable
    {
        yield 'equals' => ['=SUM(A1:A10)'];
        yield 'plus' => ['+1+1'];
        yield 'minus' => ['-2+3'];
        yield 'at' => ['@SUM(1,2)'];
        yield 'tab' => ["\t1+1"];
        yield 'cr' => ["\r=1+1"];
        yield 'lf' => ["\n=1+1"];
        yield 'spaces before equals' => ['  =CMD|"/C calc"!A0'];
        yield 'spaces before plus' => ['   +100'];
        yield 'spaces before minus' => [' -100'];
        yield 'spaces before at' => ['  @HYPERLINK("http://evil")'];
    }

    #[DataProvider('safeValueProvider')]
    public function testLeavesSafeValuesUntouched(string $input): void
    {
        $sanitizer = new CsvFormulaSanitizer();

        self::assertSame($input, $sanitizer->sanitize($input));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function safeValueProvider(): iterable
    {
        yield 'empty' => [''];
        yield 'spaces only' => ['   '];
        yield 'german decimal' => ['15,00'];
        yield 'date' => ['31.12.2026'];
        yield 'normal text with umlauts' => ['Mueller-Luedenscheid'];
        yield 'sepa reference' => ['EFG-ABC123-Mueller'];
        yield 'email address' => ['max.mustermann@example.test'];
    }

    public function testSanitizeRowProcessesEveryCell(): void
    {
        $sanitizer = new CsvFormulaSanitizer();

        $sanitized = $sanitizer->sanitizeRow([
            'CODE123',
            '15,00',
            ' =HYPERLINK("https://evil.test","click")',
            '+49 30 555',
        ]);

        self::assertSame([
            'CODE123',
            '15,00',
            '\' =HYPERLINK("https://evil.test","click")',
            "'+49 30 555",
        ], $sanitized);
    }
}
