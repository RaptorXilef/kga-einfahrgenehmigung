<?php

declare(strict_types=1);

namespace App\Tests\Unit\System\Domain;

use App\System\Domain\AuditVisibilityPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AuditVisibilityPolicyTest extends TestCase
{
    #[DataProvider('canViewAuditLogProvider')]
    public function testCanViewAuditLog(bool $isSuperadmin, bool $hasPermission, bool $expected): void
    {
        self::assertSame($expected, AuditVisibilityPolicy::canViewAuditLog($isSuperadmin, $hasPermission));
    }

    /**
     * @return iterable<string, array{0: bool, 1: bool, 2: bool}>
     */
    public static function canViewAuditLogProvider(): iterable
    {
        yield 'neither' => [false, false, false];
        yield 'permission_only' => [false, true, true];
        yield 'superadmin_only' => [true, false, true];
        yield 'both' => [true, true, true];
    }

    #[DataProvider('canViewSuperadminEventsProvider')]
    public function testCanViewSuperadminEvents(bool $isSuperadmin, bool $hasPermission, bool $expected): void
    {
        self::assertSame($expected, AuditVisibilityPolicy::canViewSuperadminEvents($isSuperadmin, $hasPermission));
    }

    /**
     * @return iterable<string, array{0: bool, 1: bool, 2: bool}>
     */
    public static function canViewSuperadminEventsProvider(): iterable
    {
        yield 'neither' => [false, false, false];
        yield 'direct_permission_only' => [false, true, true];
        yield 'superadmin_only' => [true, false, true];
        yield 'both' => [true, true, true];
    }

    #[DataProvider('resolveIncludeSuperadminProvider')]
    public function testResolveIncludeSuperadminIsStrictlyFailClosed(
        bool $requested,
        bool $isSuperadmin,
        bool $hasPermission,
        bool $expected,
    ): void {
        self::assertSame(
            $expected,
            AuditVisibilityPolicy::resolveIncludeSuperadmin($requested, $isSuperadmin, $hasPermission),
        );
    }

    /**
     * @return iterable<string, array{0: bool, 1: bool, 2: bool, 3: bool}>
     */
    public static function resolveIncludeSuperadminProvider(): iterable
    {
        yield 'not_requested_no_rights' => [false, false, false, false];
        yield 'not_requested_with_permission' => [false, false, true, false];
        yield 'not_requested_superadmin_default_hidden' => [false, true, false, false];
        yield 'not_requested_both_default_hidden' => [false, true, true, false];
        yield 'tampered_request_without_rights' => [true, false, false, false];
        yield 'requested_with_direct_permission' => [true, false, true, true];
        yield 'requested_by_superadmin' => [true, true, false, true];
        yield 'requested_with_both' => [true, true, true, true];
    }
}
