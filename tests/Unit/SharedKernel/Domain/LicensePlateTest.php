<?php

declare(strict_types=1);

namespace App\Tests\Unit\SharedKernel\Domain;

use App\SharedKernel\Domain\LicensePlate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LicensePlateTest extends TestCase
{
    #[DataProvider('provideExplicitSeparatorPlates')]
    public function testPreservesExplicitSeparatorsCleanly(string $raw, string $expectedDisplay, string $expectedNormalized): void
    {
        $plate = LicensePlate::fromString($raw);

        self::assertSame($expectedDisplay, $plate->toDisplay());
        self::assertSame($expectedNormalized, $plate->toNormalized());
        self::assertSame($expectedDisplay, (string) $plate);
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2: string}>
     */
    public static function provideExplicitSeparatorPlates(): iterable
    {
        yield 'brandenburg standard' => ['BAR-AB 123', 'BAR-AB 123', 'BARAB123'];
        yield 'berlin electric lowercase' => ['  b-ab  123e  ', 'B-AB 123E', 'BAB123E'];
        yield 'spaces around hyphen collapsed' => ['b - ab -- 123 e', 'B-AB-123 E', 'BAB123E'];
        yield 'leading and trailing hyphen trimmed' => [' -B-AB 123- ', 'B-AB 123', 'BAB123'];
        yield 'space only german plate preserved' => ['OHV XY 99', 'OHV XY 99', 'OHVXY99'];
        yield 'polish plate preserved' => ['WA 12345', 'WA 12345', 'WA12345'];
        yield 'foreign hyphenated plate preserved' => ['ab-123cd', 'AB-123CD', 'AB123CD'];
        yield 'hyphen only double collapsed' => ['b--ab123', 'B-AB123', 'BAB123'];
    }

    #[DataProvider('provideSeparatorlessGermanPlates')]
    public function testAutoFormatsSeparatorlessGermanPlatesUsingKbaLongestPrefix(string $raw, string $expectedDisplay, string $expectedNormalized): void
    {
        $plate = LicensePlate::fromString($raw);

        self::assertSame($expectedDisplay, $plate->toDisplay());
        self::assertSame($expectedNormalized, $plate->toNormalized());
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2: string}>
     */
    public static function provideSeparatorlessGermanPlates(): iterable
    {
        yield '3-letter BAR over 1-letter B' => ['BARAB123', 'BAR-AB 123', 'BARAB123'];
        yield '3-letter BAR with E suffix' => ['barab123e', 'BAR-AB 123E', 'BARAB123E'];
        yield '3-letter BAR single middle letter' => ['barx123', 'BAR-X 123', 'BARX123'];
        yield '3-letter OHV with H suffix' => ['ohvxy99h', 'OHV-XY 99H', 'OHVXY99H'];
        yield '3-letter umlaut district' => ["t\u{00F6}lxy12", "T\u{00D6}L-XY 12", "T\u{00D6}LXY12"];
        yield '2-letter PM two middle letters' => ['pmab12', 'PM-AB 12', 'PMAB12'];
        yield '2-letter PM single middle letter' => ['pmx12', 'PM-X 12', 'PMX12'];
        yield '2-letter HH' => ['hhab123', 'HH-AB 123', 'HHAB123'];
        yield '2-letter DD' => ['ddxy42', 'DD-XY 42', 'DDXY42'];
        yield '2-letter umlaut district' => ["g\u{00F6}ab99", "G\u{00D6}-AB 99", "G\u{00D6}AB99"];
        yield '1-letter Berlin BAB1234' => ['bab1234', 'B-AB 1234', 'BAB1234'];
        yield '1-letter Munich single middle' => ['ma12', 'M-A 12', 'MA12'];
        yield '1-letter Berlin with E suffix' => ['bxy99e', 'B-XY 99E', 'BXY99E'];
        yield 'partial spam suffix EST allowed' => ['est123', 'E-ST 123', 'EST123'];
    }

    #[DataProvider('provideFallbackPlates')]
    public function testKeepsForeignOrSpecialSeparatorlessPlatesIntact(string $raw, string $expected): void
    {
        $plate = LicensePlate::fromString($raw);

        self::assertSame($expected, $plate->toDisplay());
        self::assertSame($expected, $plate->toNormalized());
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function provideFallbackPlates(): iterable
    {
        yield 'five digits foreign' => ['wa12345', 'WA12345'];
        yield 'letters after digits' => ['ab123cd', 'AB123CD'];
        yield 'unknown district prefix' => ['qxab12', 'QXAB12'];
        yield 'single letter with digits' => ['b1234', 'B1234'];
        yield 'six letters before digits' => ['abcdef12', 'ABCDEF12'];
        yield 'min length 2' => ['a1', 'A1'];
        yield 'max length 15' => ['a12345678901234', 'A12345678901234'];
        yield 'multibyte umlaut max length 15 chars' => ["\u{00D6}\u{00C4}\u{00DC}123456789012", "\u{00D6}\u{00C4}\u{00DC}123456789012"];
        yield 'leading digit separatorless' => ['1bab123', '1BAB123'];
        yield 'suffix XXX after letter allowed' => ['axxx123', 'AXXX123'];
        yield 'prefix XXX before letter allowed' => ['xxxa123', 'XXXA123'];
    }

    public function testEqualityComparesNormalizedFormAcrossFormattingVariants(): void
    {
        $a = LicensePlate::fromString('B-AB 123E');
        $b = LicensePlate::fromString('B AB 123 E');
        $c = LicensePlate::fromString('bab123e');
        $other = LicensePlate::fromString('B-AB 124E');

        self::assertSame('BAB123E', $a->toNormalized());
        self::assertTrue($a->equals($b));
        self::assertTrue($a->equals($c));
        self::assertFalse($a->equals($other));
    }

    #[DataProvider('provideInvalidPlates')]
    public function testRejectsInvalidSpamAndLegacyPlaceholderPlates(string $raw, string $expectedMessage): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);

        LicensePlate::fromString($raw);
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function provideInvalidPlates(): iterable
    {
        yield 'empty' => ['', 'License plate must not be empty.'];
        yield 'whitespace only' => ['   ', 'License plate must not be empty.'];
        yield 'control char newline' => ["B-AB\n123", 'License plate must not contain control characters.'];
        yield 'control char tab' => ["B-AB\t123", 'License plate must not contain control characters.'];
        yield 'invalid underscore' => ['B_AB 123', 'License plate contains invalid characters.'];
        yield 'invalid exclamation' => ['B-AB 123!', 'License plate contains invalid characters.'];
        yield 'too short 1 char' => ['A', 'License plate must contain between 2 and 15 alphanumeric characters.'];
        yield 'too long 16 chars' => ['A123456789012345', 'License plate must contain between 2 and 15 alphanumeric characters.'];
        yield 'missing digit' => ['B-AB', 'License plate must contain at least one letter and one digit.'];
        yield 'missing letter' => ['12345', 'License plate must contain at least one letter and one digit.'];
        yield 'legacy dash placeholder' => ['---', 'License plate must contain between 2 and 15 alphanumeric characters.'];
        yield 'legacy anonymization placeholder' => ['XXX-XX 9999', 'License plate contains a disallowed placeholder or dummy value.'];
        yield 'repeated X dummy' => ['XXXX 123', 'License plate contains a disallowed placeholder or dummy value.'];
        yield 'spam TEST' => ['TEST 123', 'License plate contains a disallowed placeholder or dummy value.'];
        yield 'spam KEIN' => ['KEIN 1', 'License plate contains a disallowed placeholder or dummy value.'];
        yield 'spam KEINS' => ['KEINS 1', 'License plate contains a disallowed placeholder or dummy value.'];
        yield 'spam AUTO' => ['AUTO 1', 'License plate contains a disallowed placeholder or dummy value.'];
        yield 'spam PKW' => ['PKW 1', 'License plate contains a disallowed placeholder or dummy value.'];
        yield 'spam LKW' => ['LKW 1', 'License plate contains a disallowed placeholder or dummy value.'];
        yield 'spam UNBEKANNT' => ['UNBEKANNT 1', 'License plate contains a disallowed placeholder or dummy value.'];
        yield 'spam XXX' => ['XXX 123', 'License plate contains a disallowed placeholder or dummy value.'];
        yield 'spam DEMO' => ['DEMO 99', 'License plate contains a disallowed placeholder or dummy value.'];
        yield 'spam FAKE' => ['FAKE 12', 'License plate contains a disallowed placeholder or dummy value.'];
        yield 'spam NULL' => ['NULL 1', 'License plate contains a disallowed placeholder or dummy value.'];
        yield 'spam NONE' => ['NONE 1', 'License plate contains a disallowed placeholder or dummy value.'];
    }
}
