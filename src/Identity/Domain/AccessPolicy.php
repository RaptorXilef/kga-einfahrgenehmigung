<?php

declare(strict_types=1);

namespace App\Identity\Domain;

final class AccessPolicy
{
    public const int MIN_PASSWORD_LENGTH = 12;

    public static function assertValidPassword(string $plainPassword): void
    {
        if (trim($plainPassword) === '' || mb_strlen($plainPassword, 'UTF-8') < self::MIN_PASSWORD_LENGTH) {
            throw new IdentityInvariantException(sprintf('Das Passwort muss mindestens %d Zeichen lang sein.', self::MIN_PASSWORD_LENGTH));
        }
    }

    /**
     * @param list<string> $newRolePermissions
     * @param list<string> $newDirectPermissions
     */
    public static function assertCanSaveUser(
        EffectivePermissions $actorPermissions,
        string $actorUserId,
        ?string $targetUserId,
        bool $targetIsSuperadmin,
        bool $targetIsActive,
        array $newRolePermissions,
        array $newDirectPermissions,
        bool $newIsSuperadmin,
        bool $newIsActive,
        int $activeSuperadminCount,
    ): void {
        if (!$actorPermissions->allows(PermissionCatalog::SYSTEM_USERS_MANAGE)) {
            throw new IdentityInvariantException('Fehlende Berechtigung zur Benutzerverwaltung.');
        }

        if ($targetUserId !== null) {
            if ($targetIsSuperadmin && !$actorPermissions->isSuperadmin()) {
                throw new IdentityInvariantException('Superadmin-Konten duerfen nur von einem Superadmin bearbeitet werden.');
            }

            if ($actorUserId === $targetUserId) {
                if (!$newIsActive) {
                    throw new IdentityInvariantException('Sie koennen Ihr eigenes Konto nicht deaktivieren.');
                }

                if ($targetIsSuperadmin && !$newIsSuperadmin) {
                    throw new IdentityInvariantException('Sie koennen sich den Superadmin-Status nicht selbst entziehen.');
                }

                $resultingPermissions = EffectivePermissions::resolve(
                    $newRolePermissions,
                    $newDirectPermissions,
                    $newIsSuperadmin,
                );
                if (!$resultingPermissions->allows(PermissionCatalog::SYSTEM_USERS_MANAGE)) {
                    throw new IdentityInvariantException('Sie koennen sich das Recht zur Benutzerverwaltung nicht selbst entziehen.');
                }
            }

            if ($targetIsSuperadmin && $targetIsActive && (!$newIsSuperadmin || !$newIsActive) && $activeSuperadminCount <= 1) {
                throw new IdentityInvariantException('Der letzte aktive Superadmin kann nicht deaktiviert oder herabgestuft werden.');
            }
        }

        if (!$actorPermissions->isSuperadmin()) {
            if ($newIsSuperadmin) {
                throw new IdentityInvariantException('Nur ein Superadmin darf den Superadmin-Status vergeben.');
            }

            self::assertCanGrantAllPermissions($actorPermissions, $newRolePermissions);
            self::assertCanGrantAllPermissions($actorPermissions, $newDirectPermissions);
        }
    }

    public static function assertCanResetUserPassword(
        EffectivePermissions $actorPermissions,
        bool $targetIsSuperadmin,
        string $newPlainPassword,
    ): void {
        if (!$actorPermissions->allows(PermissionCatalog::SYSTEM_USERS_MANAGE)) {
            throw new IdentityInvariantException('Fehlende Berechtigung zum Zuruecksetzen von Passwoertern.');
        }

        if ($targetIsSuperadmin && !$actorPermissions->isSuperadmin()) {
            throw new IdentityInvariantException('Das Passwort eines Superadmins darf nur von einem Superadmin zurueckgesetzt werden.');
        }

        self::assertValidPassword($newPlainPassword);
    }

    public static function assertCanManageUserAvatar(
        EffectivePermissions $actorPermissions,
        bool $targetIsSuperadmin,
    ): void {
        if (!$actorPermissions->allows(PermissionCatalog::SYSTEM_USERS_MANAGE)) {
            throw new IdentityInvariantException('Fehlende Berechtigung zur Avatar-Verwaltung.');
        }

        if ($targetIsSuperadmin && !$actorPermissions->isSuperadmin()) {
            throw new IdentityInvariantException('Der Avatar eines Superadmins darf nur von einem Superadmin geaendert werden.');
        }
    }

    public static function assertCanDeleteUser(
        EffectivePermissions $actorPermissions,
        string $actorUserId,
        string $targetUserId,
        bool $targetIsSuperadmin,
        bool $targetIsActive,
        int $activeSuperadminCount,
    ): void {
        if (!$actorPermissions->allows(PermissionCatalog::SYSTEM_USERS_MANAGE)) {
            throw new IdentityInvariantException('Fehlende Berechtigung zum Loeschen von Benutzern.');
        }

        if ($actorUserId === $targetUserId) {
            throw new IdentityInvariantException('Sie koennen Ihr eigenes Konto nicht loeschen.');
        }

        if ($targetIsSuperadmin && !$actorPermissions->isSuperadmin()) {
            throw new IdentityInvariantException('Superadmin-Konten duerfen nur von einem Superadmin geloescht werden.');
        }

        if ($targetIsSuperadmin && $targetIsActive && $activeSuperadminCount <= 1) {
            throw new IdentityInvariantException('Der letzte aktive Superadmin kann nicht geloescht werden.');
        }
    }

    /**
     * @param list<string> $existingRolePermissions
     * @param list<string> $newPermissions
     */
    public static function assertCanSaveRole(
        EffectivePermissions $actorPermissions,
        ?string $existingRoleId,
        array $existingRolePermissions,
        array $newPermissions,
    ): void {
        if (!$actorPermissions->allows(PermissionCatalog::SYSTEM_ROLES_MANAGE)) {
            throw new IdentityInvariantException('Fehlende Berechtigung zur Rollenverwaltung.');
        }

        if ($existingRoleId === PermissionCatalog::ROLE_ADMIN_ID && !$actorPermissions->isSuperadmin()) {
            throw new IdentityInvariantException('Die Administrator-Rolle darf nur von einem Superadmin bearbeitet werden.');
        }

        if (!$actorPermissions->isSuperadmin()) {
            if ($existingRoleId !== null) {
                self::assertCanGrantAllPermissions($actorPermissions, $existingRolePermissions);
            }

            self::assertCanGrantAllPermissions($actorPermissions, $newPermissions);
        }
    }

    /**
     * @param list<string> $rolePermissions
     */
    public static function assertCanDeleteRole(
        EffectivePermissions $actorPermissions,
        string $roleId,
        bool $isSystem,
        int $assignedUserCount,
        array $rolePermissions,
    ): void {
        if (!$actorPermissions->allows(PermissionCatalog::SYSTEM_ROLES_MANAGE)) {
            throw new IdentityInvariantException('Fehlende Berechtigung zum Loeschen von Rollen.');
        }

        if ($isSystem || $roleId === PermissionCatalog::ROLE_ADMIN_ID) {
            throw new IdentityInvariantException('Systemrollen koennen nicht geloescht werden.');
        }

        if ($assignedUserCount > 0) {
            throw new IdentityInvariantException('Diese Rolle ist noch Benutzern zugewiesen und kann nicht geloescht werden.');
        }

        if (!$actorPermissions->isSuperadmin()) {
            self::assertCanGrantAllPermissions($actorPermissions, $rolePermissions);
        }
    }

    public static function canEditUser(EffectivePermissions $actorPermissions, bool $targetIsSuperadmin): bool
    {
        if (!$actorPermissions->allows(PermissionCatalog::SYSTEM_USERS_MANAGE)) {
            return false;
        }

        return !$targetIsSuperadmin || $actorPermissions->isSuperadmin();
    }

    public static function canDeleteUser(
        EffectivePermissions $actorPermissions,
        string $actorUserId,
        string $targetUserId,
        bool $targetIsSuperadmin,
        bool $targetIsActive,
        int $activeSuperadminCount,
    ): bool {
        try {
            self::assertCanDeleteUser(
                $actorPermissions,
                $actorUserId,
                $targetUserId,
                $targetIsSuperadmin,
                $targetIsActive,
                $activeSuperadminCount,
            );

            return true;
        } catch (IdentityInvariantException) {
            return false;
        }
    }

    /**
     * @param list<string> $rolePermissions
     */
    public static function canEditRole(
        EffectivePermissions $actorPermissions,
        string $roleId,
        array $rolePermissions,
    ): bool {
        try {
            self::assertCanSaveRole($actorPermissions, $roleId, $rolePermissions, $rolePermissions);

            return true;
        } catch (IdentityInvariantException) {
            return false;
        }
    }

    /**
     * @param list<string> $rolePermissions
     */
    public static function canDeleteRole(
        EffectivePermissions $actorPermissions,
        string $roleId,
        bool $isSystem,
        int $assignedUserCount,
        array $rolePermissions,
    ): bool {
        try {
            self::assertCanDeleteRole($actorPermissions, $roleId, $isSystem, $assignedUserCount, $rolePermissions);

            return true;
        } catch (IdentityInvariantException) {
            return false;
        }
    }

    /**
     * @param list<string> $permissions
     */
    private static function assertCanGrantAllPermissions(
        EffectivePermissions $actorPermissions,
        array $permissions,
    ): void {
        foreach ($permissions as $permission) {
            if (!$actorPermissions->canGrant($permission)) {
                throw new IdentityInvariantException(sprintf('Sie koennen das Recht "%s" nicht vergeben oder bearbeiten, da Sie es selbst nicht besitzen.', $permission));
            }
        }
    }
}
