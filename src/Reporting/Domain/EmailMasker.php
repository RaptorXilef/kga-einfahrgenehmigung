<?php

declare(strict_types=1);

namespace App\Reporting\Domain;

final readonly class EmailMasker
{
    public static function mask(?string $email): string
    {
        if ($email === null) {
            return '-';
        }

        $trimmed = trim($email);
        if ($trimmed === '') {
            return '-';
        }

        $atPos = strrpos($trimmed, '@');
        if ($atPos === false || $atPos === 0) {
            return '***';
        }

        $domain = substr($trimmed, $atPos + 1);
        $firstChar = mb_substr($trimmed, 0, 1, 'UTF-8');

        return sprintf('%s***@%s', $firstChar, $domain);
    }
}
