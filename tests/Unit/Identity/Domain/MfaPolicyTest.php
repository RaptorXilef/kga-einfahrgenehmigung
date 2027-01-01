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

    public function testNextOnboardingStepPrioritizesPasswordChangeBeforeMfaWithoutDeadlock(): void
    {
        self::assertSame(
            MfaPolicy::ONBOARDING_PASSWORD,
            MfaPolicy::nextOnboardingStep(true, true, PermissionCatalog::ROLE_ADMIN_ID, false),
        );
        self::assertSame(
            MfaPolicy::ONBOARDING_MFA,
            MfaPolicy::nextOnboardingStep(false, true, PermissionCatalog::ROLE_ADMIN_ID, false),
        );
        self::assertSame(
            MfaPolicy::ONBOARDING_NONE,
            MfaPolicy::nextOnboardingStep(false, true, PermissionCatalog::ROLE_ADMIN_ID, true),
        );
        self::assertSame(
            MfaPolicy::ONBOARDING_NONE,
            MfaPolicy::nextOnboardingStep(false, false, PermissionCatalog::ROLE_INSPECTOR_ID, false),
        );
    }
}
