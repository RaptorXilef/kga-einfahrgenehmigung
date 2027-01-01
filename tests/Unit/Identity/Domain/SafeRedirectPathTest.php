<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Domain;

use App\Identity\Domain\SafeRedirectPath;
use PHPUnit\Framework\TestCase;

final class SafeRedirectPathTest extends TestCase
{
    public function testAllowsValidInternalRelativePaths(): void
    {
        self::assertSame('/users', SafeRedirectPath::sanitize('/users'));
        self::assertSame('/roles?filter=system', SafeRedirectPath::sanitize(' /roles?filter=system '));
        self::assertSame('/account/security', SafeRedirectPath::sanitize('/account/security'));
    }

    public function testBlocksOpenRedirectsControlCharsAndForbiddenPaths(): void
    {
        $malicious = [
            null,
            '',
            '   ',
            'https://evil.test/phish',
            'http://localhost/users',
            '//evil.test/users',
            '/\evil.test',
            '/users\\evil',
            'javascript:alert(1)',
            "/users\r\nSet-Cookie: evil=1",
            "/users\0",
            'users',
            '/logout',
            '/logout/all',
            '/LOGOUT',
            '/api/session/keepalive',
            '/API/test',
        ];

        foreach ($malicious as $candidate) {
            self::assertSame(
                '/dashboard',
                SafeRedirectPath::sanitize($candidate, '/dashboard'),
                sprintf('Expected "%s" to be rejected.', (string) $candidate),
            );
        }
    }
}
