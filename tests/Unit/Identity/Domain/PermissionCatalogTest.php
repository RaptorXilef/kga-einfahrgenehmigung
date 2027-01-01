<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Domain;

use App\Identity\Domain\PermissionCatalog;
use PHPUnit\Framework\TestCase;

final class PermissionCatalogTest extends TestCase
{
    public function testCatalogContainsExpectedCanonicalKeysAndGroups(): void
    {
        $all = PermissionCatalog::all();
        self::assertCount(49, $all);
        self::assertTrue(PermissionCatalog::has(PermissionCatalog::ADMIN_ACCESS));
        self::assertTrue(PermissionCatalog::has(PermissionCatalog::SYSTEM_USERS_MANAGE));
        self::assertTrue(PermissionCatalog::has(PermissionCatalog::SYSTEM_ROLES_MANAGE));
        self::assertTrue(PermissionCatalog::has(PermissionCatalog::SYSTEM_AUDIT_VIEW_SUPERADMIN));
        self::assertTrue(PermissionCatalog::has('finance.camt_import'));
        self::assertTrue(PermissionCatalog::has('finance.mollie.manage'));
        self::assertFalse(PermissionCatalog::has(PermissionCatalog::WILDCARD));
        self::assertFalse(PermissionCatalog::has('unknown.key'));
        self::assertNull(PermissionCatalog::get('unknown.key'));

        $grouped = PermissionCatalog::grouped();
        self::assertArrayHasKey('Basis-Zugriff', $grouped);
        self::assertArrayHasKey('Genehmigungen', $grouped);
        self::assertArrayHasKey('Verwaltung', $grouped);
        self::assertArrayHasKey('System', $grouped);
    }

    public function testSuperadminAuditPermissionIsRestrictedAndNotImpliedBySystemManage(): void
    {
        $superadminAudit = PermissionCatalog::get(PermissionCatalog::SYSTEM_AUDIT_VIEW_SUPERADMIN);
        self::assertNotNull($superadminAudit);
        self::assertFalse($superadminAudit->assignableByNonSuperadmin);

        $systemManage = PermissionCatalog::get(PermissionCatalog::SYSTEM_MANAGE);
        self::assertNotNull($systemManage);
        self::assertNotContains(PermissionCatalog::SYSTEM_AUDIT_VIEW_SUPERADMIN, $systemManage->impliedKeys);
        self::assertContains('system.audit.view', $systemManage->impliedKeys);

        $permitsManage = PermissionCatalog::get('permits.manage');
        self::assertNotNull($permitsManage);
        self::assertContains('permits.view', $permitsManage->impliedKeys);

        $templateManage = PermissionCatalog::get('template.manage');
        self::assertNotNull($templateManage);
        self::assertContains('template.std_7', $templateManage->impliedKeys);

        $vouchersManage = PermissionCatalog::get('vouchers.manage');
        self::assertNotNull($vouchersManage);
        self::assertContains('vouchers.view', $vouchersManage->impliedKeys);

        $statsRanking = PermissionCatalog::get('stats.ranking');
        self::assertNotNull($statsRanking);
        self::assertContains('stats.view', $statsRanking->impliedKeys);

        $usersManage = PermissionCatalog::get(PermissionCatalog::SYSTEM_USERS_MANAGE);
        self::assertNotNull($usersManage);
        self::assertContains(PermissionCatalog::ADMIN_ACCESS, $usersManage->impliedKeys);
    }

    public function testFilterValidStripsUnknownAndDeduplicates(): void
    {
        $filtered = PermissionCatalog::filterValid([
            '  permits.view  ',
            'permits.view',
            'unknown.perm',
            '-permits.view',
            '*',
            '',
            'finance.view',
        ]);

        self::assertSame(['permits.view', 'finance.view'], $filtered);

        $withWildcard = PermissionCatalog::filterValid(['*', '*', 'permits.view'], allowWildcard: true);
        self::assertSame(['*', 'permits.view'], $withWildcard);
    }

    public function testDefaultRolesAreSystemRolesWithValidPermissions(): void
    {
        $defaults = PermissionCatalog::defaultRoles();
        self::assertCount(4, $defaults);

        $ids = array_column($defaults, 'id');
        self::assertSame([
            PermissionCatalog::ROLE_ADMIN_ID,
            PermissionCatalog::ROLE_FINANCE_ID,
            PermissionCatalog::ROLE_SUPPORT_ID,
            PermissionCatalog::ROLE_INSPECTOR_ID,
        ], $ids);

        foreach ($defaults as $role) {
            self::assertTrue($role['isSystem']);
            foreach ($role['permissions'] as $perm) {
                self::assertTrue(
                    $perm === PermissionCatalog::WILDCARD || PermissionCatalog::has($perm),
                    sprintf('Default role %s contains invalid permission %s', $role['id'], $perm),
                );
            }
        }
    }
}
