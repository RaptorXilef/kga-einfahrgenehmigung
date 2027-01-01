<?php

declare(strict_types=1);

namespace App\Identity\Domain;

final class SafeRedirectPath
{
    private const array BLOCKED_PREFIXES = [
        '/logout',
        '/api',
    ];

    public static function sanitize(?string $raw, string $fallback = '/dashboard'): string
    {
        if ($raw === null || preg_match('/[\x00-\x1F\x7F]/', $raw) === 1) {
            return $fallback;
        }

        $trimmed = trim($raw, ' ');
        if (
            $trimmed === ''
            || !str_starts_with($trimmed, '/')
            || str_starts_with($trimmed, '//')
            || str_contains($trimmed, '\\')
        ) {
            return $fallback;
        }

        $parts = parse_url($trimmed);
        if (
            !is_array($parts)
            || isset($parts['scheme'])
            || isset($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['port'])
        ) {
            return $fallback;
        }

        $path = $parts['path'] ?? '';
        if ($path === '' || !str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return $fallback;
        }

        $normalizedPath = strtolower($path);
        foreach (self::BLOCKED_PREFIXES as $blocked) {
            if ($normalizedPath === $blocked || str_starts_with($normalizedPath, $blocked.'/')) {
                return $fallback;
            }
        }

        return $trimmed;
    }
}
