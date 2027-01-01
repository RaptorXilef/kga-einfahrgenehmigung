<?php

declare(strict_types=1);

namespace App\Identity\Domain;

final class MfaPolicy
{
    public const string ONBOARDING_NONE = 'none';
    public const string ONBOARDING_PASSWORD = 'password';
    public const string ONBOARDING_MFA = 'mfa';

    public static function isMfaMandatory(bool $isSuperadmin, string $roleId): bool
    {
        return $isSuperadmin || $roleId === PermissionCatalog::ROLE_ADMIN_ID;
    }

    public static function hasActiveMfa(bool $hasTotp, int $passkeyCount): bool
    {
        return $hasTotp || $passkeyCount > 0;
    }

    public static function requiresMandatorySetup(bool $isSuperadmin, string $roleId, bool $hasActiveMfa): bool
    {
        return self::isMfaMandatory($isSuperadmin, $roleId) && !$hasActiveMfa;
    }

    public static function canRemoveFactor(bool $isSuperadmin, string $roleId, int $activeFactorCountAfterRemoval): bool
    {
        if (!self::isMfaMandatory($isSuperadmin, $roleId)) {
            return true;
        }

        return $activeFactorCountAfterRemoval >= 1;
    }

    public static function canDisableTotp(bool $isSuperadmin, string $roleId, int $passkeyCount): bool
    {
        return self::canRemoveFactor($isSuperadmin, $roleId, $passkeyCount);
    }

    public static function canDeletePasskey(
        bool $isSuperadmin,
        string $roleId,
        bool $hasTotp,
        int $passkeyCount,
    ): bool {
        $remainingFactors = ($hasTotp ? 1 : 0) + max(0, $passkeyCount - 1);

        return self::canRemoveFactor($isSuperadmin, $roleId, $remainingFactors);
    }

    public static function nextOnboardingStep(
        bool $mustChangePassword,
        bool $isSuperadmin,
        string $roleId,
        bool $hasActiveMfa,
    ): string {
        if ($mustChangePassword) {
            return self::ONBOARDING_PASSWORD;
        }

        if (self::requiresMandatorySetup($isSuperadmin, $roleId, $hasActiveMfa)) {
            return self::ONBOARDING_MFA;
        }

        return self::ONBOARDING_NONE;
    }
}
