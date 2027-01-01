<?php

declare(strict_types=1);

namespace App\System\Domain;

final class AuditVisibilityPolicy
{
    public static function canViewAuditLog(bool $viewerIsSuperadmin, bool $hasViewPermission): bool
    {
        return $viewerIsSuperadmin || $hasViewPermission;
    }

    public static function canViewSuperadminEvents(bool $viewerIsSuperadmin, bool $hasViewSuperadminPermission): bool
    {
        return $viewerIsSuperadmin || $hasViewSuperadminPermission;
    }

    /**
     * Fail-closed resolver: Superadmin events stay hidden by default and can ONLY
     * be included when BOTH explicitly requested AND authorized for the viewer.
     */
    public static function resolveIncludeSuperadmin(
        bool $requested,
        bool $viewerIsSuperadmin,
        bool $hasViewSuperadminPermission,
    ): bool {
        if (!$requested) {
            return false;
        }

        return self::canViewSuperadminEvents($viewerIsSuperadmin, $hasViewSuperadminPermission);
    }
}
