<?php

declare(strict_types=1);

namespace App\Identity\Domain;

final class TotpGenerator
{
    public const int PERIOD_SECONDS = 30;
    public const int DIGITS = 6;
    public const int WINDOW_TOLERANCE = 1;
    public const int SECRET_BYTES = 20;

    public static function generateSecret(): string
    {
        return Base32Codec::encode(random_bytes(self::SECRET_BYTES));
    }

    public static function currentSlice(int $unixTimestamp): int
    {
        if ($unixTimestamp < 0) {
            throw new IdentityInvariantException('Zeitstempel fuer TOTP darf nicht negativ sein.');
        }

        return intdiv($unixTimestamp, self::PERIOD_SECONDS);
    }

    public static function codeForSlice(string $base32Secret, int $slice): string
    {
        if ($slice < 0) {
            throw new IdentityInvariantException('TOTP-Zeitschritt darf nicht negativ sein.');
        }

        $key = Base32Codec::decode($base32Secret);
        if ($key === '') {
            throw new IdentityInvariantException('TOTP-Geheimnis darf nicht leer sein.');
        }

        $high = ($slice >> 32) & 0xFFFFFFFF;
        $low = $slice & 0xFFFFFFFF;
        $counter = pack('N2', $high, $low);

        $hmac = hash_hmac('sha1', $counter, $key, true);
        $offset = ord($hmac[19]) & 0x0F;

        $binaryCode = ((ord($hmac[$offset]) & 0x7F) << 24)
            | ((ord($hmac[$offset + 1]) & 0xFF) << 16)
            | ((ord($hmac[$offset + 2]) & 0xFF) << 8)
            | (ord($hmac[$offset + 3]) & 0xFF);

        return str_pad((string) ($binaryCode % 1_000_000), self::DIGITS, '0', STR_PAD_LEFT);
    }

    public static function verifyCode(
        string $base32Secret,
        string $inputCode,
        int $unixTimestamp,
        ?int $lastUsedSlice = null,
    ): ?int {
        $normalized = preg_replace('/[\s-]+/', '', trim($inputCode)) ?? '';
        if (preg_match('/^\d{6}$/', $normalized) !== 1) {
            return null;
        }

        $current = self::currentSlice($unixTimestamp);

        for ($offset = -self::WINDOW_TOLERANCE; $offset <= self::WINDOW_TOLERANCE; ++$offset) {
            $candidateSlice = $current + $offset;
            if ($candidateSlice < 0) {
                continue;
            }

            if ($lastUsedSlice !== null && $candidateSlice <= $lastUsedSlice) {
                continue;
            }

            $expected = self::codeForSlice($base32Secret, $candidateSlice);
            if (hash_equals($expected, $normalized)) {
                return $candidateSlice;
            }
        }

        return null;
    }

    public static function buildOtpAuthUri(string $issuer, string $accountLabel, string $base32Secret): string
    {
        $cleanIssuer = trim($issuer);
        $cleanLabel = trim($accountLabel);
        $cleanSecret = strtoupper(preg_replace('/[\s-]+/', '', $base32Secret) ?? '');

        if ($cleanIssuer === '' || $cleanLabel === '' || $cleanSecret === '') {
            throw new IdentityInvariantException('Fuer die Authenticator-URI sind Aussteller, Kontoname und Schluessel erforderlich.');
        }

        // Validate Base32 secret before emitting URI.
        Base32Codec::decode($cleanSecret);

        $encodedIssuer = rawurlencode($cleanIssuer);
        $encodedLabel = rawurlencode($cleanLabel);

        return sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
            $encodedIssuer,
            $encodedLabel,
            $cleanSecret,
            $encodedIssuer,
            self::DIGITS,
            self::PERIOD_SECONDS,
        );
    }

    public static function formatSecretForManualEntry(string $base32Secret): string
    {
        $clean = strtoupper(preg_replace('/[\s-]+/', '', $base32Secret) ?? '');

        return trim(chunk_split($clean, 4, ' '));
    }
}
