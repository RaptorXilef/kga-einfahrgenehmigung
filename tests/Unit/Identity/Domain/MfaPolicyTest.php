<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Domain;

use App\Identity\Domain\MfaPolicy;
use App\Identity\Domain\PermissionCatalog;
use PHPUnit\Framework\TestCase;

final class MfaPolicyTest extends TestCase
{
    public function testMandatoryMfaAppliesToSuperadminAndAdminRoleOnly(): void
    {
        self::assertTrue(MfaPolicy::isMfaMandatory(true, PermissionCatalog::ROLE_INSPECTOR_ID));
        self::assertTrue(MfaPolicy::isMfaMandatory(true, PermissionCatalog::ROLE_ADMIN_ID));
        self::assertTrue(MfaPolicy::isMfaMandatory(false, PermissionCatalog::ROLE_ADMIN_ID));

        self::assertFalse(MfaPolicy::isMfaMandatory(false, PermissionCatalog::ROLE_FINANCE_ID));
        self::assertFalse(MfaPolicy::isMfaMandatory(false, PermissionCatalog::ROLE_SUPPORT_ID));
        self::assertFalse(MfaPolicy::isMfaMandatory(false, PermissionCatalog::ROLE_INSPECTOR_ID));
        self::assertFalse(MfaPolicy::isMfaMandatory(false, 'role_custom_1234'));
    }

    public function testHasActiveMfaRecognizesTotpOrPasskeys(): void
    {
        self::assertFalse(MfaPolicy::hasActiveMfa(false, 0));
        self::assertFalse(MfaPolicy::hasActiveMfa(false, -1));
        self::assertTrue(MfaPolicy::hasActiveMfa(true, 0));
        self::assertTrue(MfaPolicy::hasActiveMfa(false, 1));
        self::assertTrue(MfaPolicy::hasActiveMfa(false, 3));
        self::assertTrue(MfaPolicy::hasActiveMfa(true, 2));
    }

    public function testRequiresMandatorySetupAndFactorRemovalGuard(): void
    {
        self::assertTrue(MfaPolicy::requiresMandatorySetup(true, PermissionCatalog::ROLE_ADMIN_ID, false));
        self::assertFalse(MfaPolicy::requiresMandatorySetup(true, PermissionCatalog::ROLE_ADMIN_ID, true));
        self::assertTrue(MfaPolicy::requiresMandatorySetup(false, PermissionCatalog::ROLE_ADMIN_ID, false));
        self::assertFalse(MfaPolicy::requiresMandatorySetup(false, PermissionCatalog::ROLE_SUPPORT_ID, false));

        self::assertFalse(MfaPolicy::canRemoveFactor(true, PermissionCatalog::ROLE_ADMIN_ID, 0));
        self::assertTrue(MfaPolicy::canRemoveFactor(true, PermissionCatalog::ROLE_ADMIN_ID, 1));
        self::assertFalse(MfaPolicy::canRemoveFactor(false, PermissionCatalog::ROLE_ADMIN_ID, 0));
        self::assertTrue(MfaPolicy::canRemoveFactor(false, PermissionCatalog::ROLE_SUPPORT_ID, 0));
    }

    public function testCanDisableTotpEnforcesAntiLockoutForMandatoryRolesOnly(): void
    {
        // Mandatory roles: Superadmin or role_admin need at least 1 passkey to disable TOTP.
        self::assertFalse(MfaPolicy::canDisableTotp(true, PermissionCatalog::ROLE_ADMIN_ID, 0));
        self::assertTrue(MfaPolicy::canDisableTotp(true, PermissionCatalog::ROLE_ADMIN_ID, 1));
        self::assertTrue(MfaPolicy::canDisableTotp(true, PermissionCatalog::ROLE_INSPECTOR_ID, 2));
        self::assertFalse(MfaPolicy::canDisableTotp(false, PermissionCatalog::ROLE_ADMIN_ID, 0));
        self::assertTrue(MfaPolicy::canDisableTotp(false, PermissionCatalog::ROLE_ADMIN_ID, 1));

        // Optional roles: can disable TOTP even with 0 passkeys.
        self::assertTrue(MfaPolicy::canDisableTotp(false, PermissionCatalog::ROLE_FINANCE_ID, 0));
        self::assertTrue(MfaPolicy::canDisableTotp(false, PermissionCatalog::ROLE_SUPPORT_ID, 0));
        self::assertTrue(MfaPolicy::canDisableTotp(false, PermissionCatalog::ROLE_INSPECTOR_ID, 0));
        self::assertTrue(MfaPolicy::canDisableTotp(false, 'role_custom_99', 0));
    }

    public function testCanDeletePasskeyEnforcesAntiLockoutForMandatoryRolesOnly(): void
    {
        // Superadmin / role_admin with TOTP disabled: cannot delete last passkey, CAN delete if >= 2 passkeys.
        self::assertFalse(MfaPolicy::canDeletePasskey(true, PermissionCatalog::ROLE_ADMIN_ID, false, 0));
        self::assertFalse(MfaPolicy::canDeletePasskey(true, PermissionCatalog::ROLE_ADMIN_ID, false, 1));
        self::assertTrue(MfaPolicy::canDeletePasskey(true, PermissionCatalog::ROLE_ADMIN_ID, false, 2));
        self::assertFalse(MfaPolicy::canDeletePasskey(false, PermissionCatalog::ROLE_ADMIN_ID, false, 1));
        self::assertTrue(MfaPolicy::canDeletePasskey(false, PermissionCatalog::ROLE_ADMIN_ID, false, 2));

        // Superadmin / role_admin with TOTP enabled: can delete even the only passkey.
        self::assertTrue(MfaPolicy::canDeletePasskey(true, PermissionCatalog::ROLE_ADMIN_ID, true, 1));
        self::assertTrue(MfaPolicy::canDeletePasskey(false, PermissionCatalog::ROLE_ADMIN_ID, true, 1));
        self::assertTrue(MfaPolicy::canDeletePasskey(true, PermissionCatalog::ROLE_ADMIN_ID, true, 0));

        // Optional roles: can always delete their passkeys even without TOTP.
        self::assertTrue(MfaPolicy::canDeletePasskey(false, PermissionCatalog::ROLE_FINANCE_ID, false, 1));
        self::assertTrue(MfaPolicy::canDeletePasskey(false, PermissionCatalog::ROLE_SUPPORT_ID, false, 1));
        self::assertTrue(MfaPolicy::canDeletePasskey(false, PermissionCatalog::ROLE_INSPECTOR_ID, false, 1));
    }

    public function testNextOnboardingStepPrioritizesPasswordChangeBeforeMfaWithoutDeadlock(): void
    {
        self::assertSame(
            MfaPolicy::ONBOARDING_PASSWORD,
            MfaPolicy::nextOnboardingStep(true, true, PermissionCatalog::ROLE_ADMIN_ID, MfaPolicy::hasActiveMfa(false, 0)),
        );
        self::assertSame(
            MfaPolicy::ONBOARDING_MFA,
            MfaPolicy::nextOnboardingStep(false, true, PermissionCatalog::ROLE_ADMIN_ID, MfaPolicy::hasActiveMfa(false, 0)),
        );
        self::assertSame(
            MfaPolicy::ONBOARDING_NONE,
            MfaPolicy::nextOnboardingStep(false, true, PermissionCatalog::ROLE_ADMIN_ID, MfaPolicy::hasActiveMfa(true, 0)),
        );
        self::assertSame(
            MfaPolicy::ONBOARDING_NONE,
            MfaPolicy::nextOnboardingStep(false, true, PermissionCatalog::ROLE_ADMIN_ID, MfaPolicy::hasActiveMfa(false, 1)),
        );
        self::assertSame(
            MfaPolicy::ONBOARDING_NONE,
            MfaPolicy::nextOnboardingStep(false, false, PermissionCatalog::ROLE_INSPECTOR_ID, MfaPolicy::hasActiveMfa(false, 0)),
        );
    }
}
