<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Domain;

use App\Identity\Domain\AccessPolicy;
use App\Identity\Domain\EffectivePermissions;
use App\Identity\Domain\IdentityInvariantException;
use App\Identity\Domain\PermissionCatalog;
use PHPUnit\Framework\TestCase;

final class AccessPolicyTest extends TestCase
{
    public function testPasswordPolicyRequiresAtLeastTwelveNonBlankCharacters(): void
    {
        AccessPolicy::assertValidPassword('ValidPass123');
        $this->addToAssertionCount(1);

        try {
            AccessPolicy::assertValidPassword('ShortPass11');
            self::fail('Expected IdentityInvariantException for 11-char password.');
        } catch (IdentityInvariantException) {
            $this->addToAssertionCount(1);
        }

        try {
            AccessPolicy::assertValidPassword('            ');
            self::fail('Expected IdentityInvariantException for blank password.');
        } catch (IdentityInvariantException) {
            $this->addToAssertionCount(1);
        }

        // 11 multibyte UTF-8 characters (22 bytes) must still fail character-length check.
        try {
            AccessPolicy::assertValidPassword(str_repeat('ä', 11));
            self::fail('Expected IdentityInvariantException for 11-char multibyte password.');
        } catch (IdentityInvariantException) {
            $this->addToAssertionCount(1);
        }
    }

    public function testUserManagementBlocksUnauthorizedActor(): void
    {
        $inspector = EffectivePermissions::resolve(['admin.access', 'permits.view'], [], false);

        self::assertFalse(AccessPolicy::canEditUser($inspector, false));
        self::assertFalse(AccessPolicy::canDeleteUser($inspector, 'u1', 'u2', false, true, 1));

        $this->expectException(IdentityInvariantException::class);
        AccessPolicy::assertCanSaveUser($inspector, 'u1', null, false, false, ['permits.view'], [], false, true, 1);
    }

    public function testSelfProtectionPreventsDeactivationDemotionAndSelfLockout(): void
    {
        $superadmin = EffectivePermissions::resolve(['*'], [], true);

        // Self-deactivation blocked
        try {
            AccessPolicy::assertCanSaveUser($superadmin, 'u1', 'u1', true, true, ['*'], [], true, false, 2);
            self::fail('Expected self-deactivation to fail.');
        } catch (IdentityInvariantException) {
            $this->addToAssertionCount(1);
        }

        // Self-demotion from Superadmin blocked
        try {
            AccessPolicy::assertCanSaveUser($superadmin, 'u1', 'u1', true, true, ['*'], [], false, true, 2);
            self::fail('Expected self-demotion to fail.');
        } catch (IdentityInvariantException) {
            $this->addToAssertionCount(1);
        }

        // Non-superadmin stripping own system.users.manage blocked
        $userManager = EffectivePermissions::resolve(['system.users.manage', 'permits.view'], [], false);
        try {
            AccessPolicy::assertCanSaveUser($userManager, 'u2', 'u2', false, true, ['permits.view'], [], false, true, 1);
            self::fail('Expected stripping own system.users.manage to fail.');
        } catch (IdentityInvariantException) {
            $this->addToAssertionCount(1);
        }

        // Self-edit keeping system.users.manage allowed
        AccessPolicy::assertCanSaveUser($userManager, 'u2', 'u2', false, true, ['system.users.manage'], [], false, true, 1);
        $this->addToAssertionCount(1);
    }

    public function testLastActiveSuperadminCannotBeDeactivatedDemotedOrDeleted(): void
    {
        $superadmin = EffectivePermissions::resolve(['*'], [], true);

        // Demoting another superadmin when activeSuperadminCount === 1 blocked
        try {
            AccessPolicy::assertCanSaveUser($superadmin, 'u1', 'u2', true, true, ['*'], [], false, true, 1);
            self::fail('Expected last superadmin demotion to fail.');
        } catch (IdentityInvariantException) {
            $this->addToAssertionCount(1);
        }

        // Deactivating last active superadmin blocked
        try {
            AccessPolicy::assertCanSaveUser($superadmin, 'u1', 'u2', true, true, ['*'], [], true, false, 1);
            self::fail('Expected last superadmin deactivation to fail.');
        } catch (IdentityInvariantException) {
            $this->addToAssertionCount(1);
        }

        // Deleting last active superadmin blocked
        self::assertFalse(AccessPolicy::canDeleteUser($superadmin, 'u1', 'u2', true, true, 1));

        // When 2 active superadmins exist, demoting or deleting the other one succeeds
        AccessPolicy::assertCanSaveUser($superadmin, 'u1', 'u2', true, true, ['*'], [], false, true, 2);
        self::assertTrue(AccessPolicy::canDeleteUser($superadmin, 'u1', 'u2', true, true, 2));
        // Deleting self is still blocked even with 2 superadmins
        self::assertFalse(AccessPolicy::canDeleteUser($superadmin, 'u1', 'u1', true, true, 2));
        // Deleting an INACTIVE superadmin when 1 active remains succeeds
        self::assertTrue(AccessPolicy::canDeleteUser($superadmin, 'u1', 'u3', true, false, 1));

        // Keeping the last active superadmin active and superadmin succeeds
        AccessPolicy::assertCanSaveUser($superadmin, 'u1', 'u2', true, true, ['*'], [], true, true, 1);
        $this->addToAssertionCount(1);
    }

    public function testAntiPrivilegeEscalationBlocksNonSuperadminFromGrantingHigherRightsOrTouchingSuperadmin(): void
    {
        $limitedManager = EffectivePermissions::resolve(['system.users.manage', 'permits.view'], [], false);

        self::assertFalse(AccessPolicy::canEditUser($limitedManager, true));
        self::assertTrue(AccessPolicy::canEditUser($limitedManager, false));
        self::assertFalse(AccessPolicy::canDeleteUser($limitedManager, 'u2', 'u1', true, true, 2));

        // Cannot edit Superadmin
        try {
            AccessPolicy::assertCanSaveUser($limitedManager, 'u2', 'u1', true, true, ['permits.view'], [], false, true, 2);
            self::fail('Expected editing Superadmin by non-Superadmin to fail.');
        } catch (IdentityInvariantException) {
            $this->addToAssertionCount(1);
        }

        // Cannot grant is_superadmin
        try {
            AccessPolicy::assertCanSaveUser($limitedManager, 'u2', null, false, false, ['permits.view'], [], true, true, 1);
            self::fail('Expected granting Superadmin by non-Superadmin to fail.');
        } catch (IdentityInvariantException) {
            $this->addToAssertionCount(1);
        }

        // Cannot assign role with permission actor does not possess
        try {
            AccessPolicy::assertCanSaveUser($limitedManager, 'u2', null, false, false, ['finance.manage'], [], false, true, 1);
            self::fail('Expected escalating via role permission to fail.');
        } catch (IdentityInvariantException) {
            $this->addToAssertionCount(1);
        }

        // Cannot assign direct permission actor does not possess
        try {
            AccessPolicy::assertCanSaveUser($limitedManager, 'u2', null, false, false, ['permits.view'], ['system.roles.manage'], false, true, 1);
            self::fail('Expected escalating via direct permission to fail.');
        } catch (IdentityInvariantException) {
            $this->addToAssertionCount(1);
        }

        // Cannot assign wildcard role
        try {
            AccessPolicy::assertCanSaveUser($limitedManager, 'u2', null, false, false, ['*'], [], false, true, 1);
            self::fail('Expected assigning wildcard role by non-Superadmin to fail.');
        } catch (IdentityInvariantException) {
            $this->addToAssertionCount(1);
        }

        // Resetting password / managing avatar of Superadmin blocked
        try {
            AccessPolicy::assertCanResetUserPassword($limitedManager, true, 'StrongPass1234');
            self::fail('Expected password reset on Superadmin to fail.');
        } catch (IdentityInvariantException) {
            $this->addToAssertionCount(1);
        }

        try {
            AccessPolicy::assertCanManageUserAvatar($limitedManager, true);
            self::fail('Expected avatar change on Superadmin to fail.');
        } catch (IdentityInvariantException) {
            $this->addToAssertionCount(1);
        }

        // Resetting password with too-short password fails even for non-superadmin target
        try {
            AccessPolicy::assertCanResetUserPassword($limitedManager, false, 'TooShort11');
            self::fail('Expected short password reset to fail.');
        } catch (IdentityInvariantException) {
            $this->addToAssertionCount(1);
        }

        // Allowed subset works
        AccessPolicy::assertCanSaveUser($limitedManager, 'u2', null, false, false, ['permits.view'], ['system.users.manage'], false, true, 1);
        AccessPolicy::assertCanResetUserPassword($limitedManager, false, 'StrongPass1234');
        AccessPolicy::assertCanManageUserAvatar($limitedManager, false);
        $this->addToAssertionCount(3);
    }

    public function testRolePolicyProtectsSystemRolesInUseRolesAndPreventsEscalation(): void
    {
        $superadmin = EffectivePermissions::resolve(['*'], [], true);
        $roleManager = EffectivePermissions::resolve(['system.roles.manage', 'permits.view', 'finance.view'], [], false);
        $noRolePerm = EffectivePermissions::resolve(['admin.access'], [], false);

        self::assertFalse(AccessPolicy::canEditRole($noRolePerm, 'role_custom', ['permits.view']));
        self::assertFalse(AccessPolicy::canDeleteRole($noRolePerm, 'role_custom', false, 0, ['permits.view']));

        // Non-Superadmin cannot edit role_admin or roles with higher permissions
        self::assertFalse(AccessPolicy::canEditRole($roleManager, PermissionCatalog::ROLE_ADMIN_ID, ['*']));
        self::assertFalse(AccessPolicy::canEditRole($roleManager, 'role_other', ['vouchers.delete']));
        self::assertTrue(AccessPolicy::canEditRole($roleManager, 'role_custom', ['permits.view']));

        // Non-Superadmin cannot save unowned permissions into a role
        try {
            AccessPolicy::assertCanSaveRole($roleManager, null, [], ['permits.view', 'system.audit.view_superadmin']);
            self::fail('Expected escalating via role save to fail.');
        } catch (IdentityInvariantException) {
            $this->addToAssertionCount(1);
        }

        // Non-Superadmin cannot modify an existing role holding permissions actor does not possess, even if shrinking them
        try {
            AccessPolicy::assertCanSaveRole($roleManager, 'role_other', ['vouchers.delete'], ['permits.view']);
            self::fail('Expected modifying existing role with unowned permissions to fail.');
        } catch (IdentityInvariantException) {
            $this->addToAssertionCount(1);
        }

        // Superadmin can edit role_admin and custom roles
        self::assertTrue(AccessPolicy::canEditRole($superadmin, PermissionCatalog::ROLE_ADMIN_ID, ['*']));
        self::assertTrue(AccessPolicy::canEditRole($superadmin, 'role_custom', ['permits.view']));

        // Delete guards: system role, role_admin, assigned users > 0, unowned perms
        self::assertFalse(AccessPolicy::canDeleteRole($superadmin, PermissionCatalog::ROLE_FINANCE_ID, true, 0, ['finance.view']));
        self::assertFalse(AccessPolicy::canDeleteRole($superadmin, PermissionCatalog::ROLE_ADMIN_ID, false, 0, ['*']));
        self::assertFalse(AccessPolicy::canDeleteRole($superadmin, 'role_custom', false, 1, ['permits.view']));
        self::assertFalse(AccessPolicy::canDeleteRole($roleManager, 'role_custom', false, 0, ['vouchers.delete']));
        self::assertTrue(AccessPolicy::canDeleteRole($roleManager, 'role_custom', false, 0, ['permits.view']));
        self::assertTrue(AccessPolicy::canDeleteRole($superadmin, 'role_custom', false, 0, ['vouchers.delete']));
    }
}
