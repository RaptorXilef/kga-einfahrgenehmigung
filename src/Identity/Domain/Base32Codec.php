<?php

declare(strict_types=1);

namespace App\Identity\Domain;

final class Base32Codec
{
    private const string ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function encode(string $binary): string
    {
        if ($binary === '') {
            return '';
        }

        $output = '';
        $buffer = 0;
        $bitsLeft = 0;
        $length = strlen($binary);

        for ($i = 0; $i < $length; ++$i) {
            $buffer = ($buffer << 8) | ord($binary[$i]);
            $bitsLeft += 8;

            while ($bitsLeft >= 5) {
                $bitsLeft -= 5;
                $output .= self::ALPHABET[($buffer >> $bitsLeft) & 0x1F];
            }
        }

        if ($bitsLeft > 0) {
            $output .= self::ALPHABET[($buffer << (5 - $bitsLeft)) & 0x1F];
        }

        return $output;
    }

    public static function decode(string $encoded): string
    {
        $normalized = strtoupper(preg_replace('/[\s-]+/', '', $encoded) ?? '');
        $normalized = rtrim($normalized, '=');
        if ($normalized === '') {
            return '';
        }

        $output = '';
        $buffer = 0;
        $bitsLeft = 0;
        $length = strlen($normalized);

        for ($i = 0; $i < $length; ++$i) {
            $char = $normalized[$i];
            $value = strpos(self::ALPHABET, $char);
            if ($value === false) {
                throw new IdentityInvariantException('Ungueltiges Base32-Zeichen im TOTP-Geheimnis.');
            }

            $buffer = ($buffer << 5) | $value;
            $bitsLeft += 5;

            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }
}
