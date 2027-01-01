<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Domain;

use App\Identity\Domain\EffectivePermissions;
use App\Identity\Domain\PermissionCatalog;
use PHPUnit\Framework\TestCase;

final class EffectivePermissionsTest extends TestCase
{
    public function testSuperadminReceivesAllPermissionsIncludingSuperadminAuditAndWildcard(): void
    {
        $perms = EffectivePermissions::resolve([], [], isSuperadmin: true);

        self::assertTrue($perms->isSuperadmin());
        self::assertTrue($perms->hasWildcard());
        self::assertTrue($perms->allows(PermissionCatalog::SUPERADMIN_ATTRIBUTE));
        self::assertTrue($perms->allows(PermissionCatalog::WILDCARD));
        self::assertTrue($perms->allows(PermissionCatalog::SYSTEM_AUDIT_VIEW_SUPERADMIN));
        self::assertTrue($perms->allows('permits.view'));
        self::assertTrue($perms->canGrant(PermissionCatalog::WILDCARD));
        self::assertTrue($perms->canGrant(PermissionCatalog::SYSTEM_AUDIT_VIEW_SUPERADMIN));
        self::assertFalse($perms->canGrant('unknown.permission'));
        self::assertCount(count(PermissionCatalog::all()), $perms->allKeys());
    }

    public function testRoleWildcardExcludesSuperadminAuditAndCannotGrantWildcard(): void
    {
        $perms = EffectivePermissions::resolve([PermissionCatalog::WILDCARD], [], isSuperadmin: false);

        self::assertFalse($perms->isSuperadmin());
        self::assertTrue($perms->hasWildcard());
        self::assertFalse($perms->allows(PermissionCatalog::SUPERADMIN_ATTRIBUTE));
        self::assertTrue($perms->allows(PermissionCatalog::WILDCARD));
        self::assertTrue($perms->allows(PermissionCatalog::SYSTEM_USERS_MANAGE));
        self::assertTrue($perms->allows('system.audit.view'));
        self::assertFalse($perms->allows(PermissionCatalog::SYSTEM_AUDIT_VIEW_SUPERADMIN));
        self::assertFalse($perms->canGrant(PermissionCatalog::WILDCARD));
        self::assertFalse($perms->canGrant(PermissionCatalog::SYSTEM_AUDIT_VIEW_SUPERADMIN));
        self::assertTrue($perms->canGrant('permits.view'));
    }

    public function testExplicitDirectGrantOfSuperadminAuditIsHonored(): void
    {
        $perms = EffectivePermissions::resolve(
            [PermissionCatalog::WILDCARD],
            [PermissionCatalog::SYSTEM_AUDIT_VIEW_SUPERADMIN],
            isSuperadmin: false,
        );

        self::assertTrue($perms->allows(PermissionCatalog::SYSTEM_AUDIT_VIEW_SUPERADMIN));
        // Still cannot grant it further as a non-Superadmin!
        self::assertFalse($perms->canGrant(PermissionCatalog::SYSTEM_AUDIT_VIEW_SUPERADMIN));
    }

    public function testAdditiveUnionAndImplicationRulesWorkAndIgnoreUnknownOrNegationKeys(): void
    {
        $perms = EffectivePermissions::resolve(
            ['admin.access', 'permits.view', 'unknown.legacy', '-permits.view'],
            ['system.manage', 'stats.charts', 'finance.manage'],
            isSuperadmin: false,
        );

        self::assertFalse($perms->hasWildcard());
        self::assertTrue($perms->allows('permits.view'));
        self::assertTrue($perms->allows('stats.view'));
        self::assertTrue($perms->allows('stats.charts'));
        self::assertTrue($perms->allows('finance.camt_import'));
        self::assertTrue($perms->allows('finance.mollie.manage'));
        self::assertTrue($perms->allows('system.audit.view'));
        self::assertTrue($perms->allows(PermissionCatalog::SYSTEM_USERS_MANAGE));
        self::assertFalse($perms->allows(PermissionCatalog::SYSTEM_AUDIT_VIEW_SUPERADMIN));
        self::assertFalse($perms->allows('vouchers.view'));
        self::assertFalse($perms->allows('unknown.legacy'));

        self::assertTrue($perms->allowsAll(['permits.view', 'stats.view', 'system.audit.view']));
        self::assertFalse($perms->allowsAll(['permits.view', 'vouchers.view']));
        self::assertTrue($perms->canGrant('finance.view'));
        self::assertFalse($perms->canGrant('vouchers.view'));
    }

    public function testAllKeysAreReturnedSorted(): void
    {
        $perms = EffectivePermissions::resolve(['  vouchers.view  ', 'admin.access'], [], false);

        self::assertSame(['admin.access', 'vouchers.view'], $perms->allKeys());
        self::assertTrue($perms->canGrant('  vouchers.view  '));
    }
}
