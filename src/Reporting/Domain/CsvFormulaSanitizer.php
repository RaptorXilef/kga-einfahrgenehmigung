<?php

declare(strict_types=1);

namespace App\Reporting\Domain;

final readonly class CsvFormulaSanitizer
{
    /** @var list<string> */
    private const array DANGEROUS_PREFIXES = ['=', '+', '-', '@', "\t", "\r", "\n"];

    public function sanitize(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (in_array($value[0], self::DANGEROUS_PREFIXES, true)) {
            return "'".$value;
        }

        $trimmed = ltrim($value, " \t\r\n\v\0");
        if ($trimmed !== '' && in_array($trimmed[0], self::DANGEROUS_PREFIXES, true)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * @param list<string> $cells
     *
     * @return list<string>
     */
    public function sanitizeRow(array $cells): array
    {
        return array_map($this->sanitize(...), $cells);
    }
}
