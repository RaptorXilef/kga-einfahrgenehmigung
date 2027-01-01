<?php

declare(strict_types=1);

namespace App\System\Domain;

final class AuditContextRedactor
{
    public const string REDACTED_PLACEHOLDER = '[REDACTED]';
    public const string MAX_DEPTH_PLACEHOLDER = '[MAX_DEPTH]';
    public const string UNSERIALIZABLE_PLACEHOLDER = '[UNSERIALIZABLE]';
    public const int MAX_DEPTH = 6;
    public const int MAX_STRING_LENGTH = 500;
    public const int MAX_ITEMS_PER_LEVEL = 50;

    /**
     * Case-insensitive key substrings that MUST always be redacted.
     *
     * @var list<string>
     */
    public const array SENSITIVE_KEY_PATTERNS = [
        'password',
        'pass',
        'secret',
        'token',
        'totp',
        'recovery',
        'credential',
        'private_key',
        'authorization',
        'cookie',
        'hash',
        'api_key',
        'encryption_key',
    ];

    /**
     * @param array<string, mixed> $context
     *
     * @return array<string, mixed>
     */
    public static function redact(array $context): array
    {
        /** @var array<string, mixed> $sanitized */
        $sanitized = self::sanitizeArray($context, 0);

        return $sanitized;
    }

    public static function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower($key);
        foreach (self::SENSITIVE_KEY_PATTERNS as $pattern) {
            if (str_contains($normalized, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return array<array-key, mixed>
     */
    private static function sanitizeArray(array $data, int $depth): array
    {
        $result = [];
        $count = 0;

        foreach ($data as $key => $value) {
            if ($count >= self::MAX_ITEMS_PER_LEVEL) {
                $result['_truncated_items'] = count($data) - self::MAX_ITEMS_PER_LEVEL;
                break;
            }
            ++$count;

            if (is_string($key) && self::isSensitiveKey($key)) {
                $result[$key] = self::REDACTED_PLACEHOLDER;
                continue;
            }

            $result[$key] = self::sanitizeValue($value, $depth);
        }

        return $result;
    }

    private static function sanitizeValue(mixed $value, int $depth): mixed
    {
        if (is_array($value)) {
            if ($depth >= self::MAX_DEPTH) {
                return self::MAX_DEPTH_PLACEHOLDER;
            }

            return self::sanitizeArray($value, $depth + 1);
        }

        if (is_string($value)) {
            return self::truncateString($value);
        }

        if (is_int($value) || is_bool($value) || $value === null) {
            return $value;
        }

        if (is_float($value)) {
            return is_finite($value) ? $value : null;
        }

        if ($value instanceof \BackedEnum) {
            return is_string($value->value) ? self::truncateString($value->value) : $value->value;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format(\DateTimeInterface::ATOM);
        }

        if ($value instanceof \Stringable) {
            return self::truncateString((string) $value);
        }

        return self::UNSERIALIZABLE_PLACEHOLDER;
    }

    private static function truncateString(string $value): string
    {
        if (mb_strlen($value, 'UTF-8') <= self::MAX_STRING_LENGTH) {
            return $value;
        }

        return mb_substr($value, 0, self::MAX_STRING_LENGTH, 'UTF-8').'...';
    }
}
