<?php

declare(strict_types=1);

namespace App\Identity\Domain;

final readonly class EffectivePermissions
{
    /**
     * @param array<string, true> $granted
     */
    private function __construct(
        private bool $isSuperadmin,
        private bool $hasWildcard,
        private array $granted,
    ) {
    }

    /**
     * @param list<string> $rolePermissions
     * @param list<string> $directPermissions
     */
    public static function resolve(
        array $rolePermissions,
        array $directPermissions,
        bool $isSuperadmin,
    ): self {
        $catalog = PermissionCatalog::all();

        if ($isSuperadmin) {
            $allGranted = [];
            foreach ($catalog as $key => $_definition) {
                $allGranted[$key] = true;
            }

            return new self(true, true, $allGranted);
        }

        $granted = [];
        $hasWildcard = false;

        foreach (array_merge($rolePermissions, $directPermissions) as $rawKey) {
            $key = trim($rawKey);
            if ($key === PermissionCatalog::WILDCARD) {
                $hasWildcard = true;
                continue;
            }

            $definition = $catalog[$key] ?? null;
            if ($definition === null) {
                continue;
            }

            $granted[$key] = true;
            foreach ($definition->impliedKeys as $impliedKey) {
                if (isset($catalog[$impliedKey])) {
                    $granted[$impliedKey] = true;
                }
            }
        }

        if ($hasWildcard) {
            foreach ($catalog as $key => $definition) {
                if ($definition->assignableByNonSuperadmin) {
                    $granted[$key] = true;
                }
            }
        }

        return new self(false, $hasWildcard, $granted);
    }

    public function isSuperadmin(): bool
    {
        return $this->isSuperadmin;
    }

    public function hasWildcard(): bool
    {
        return $this->hasWildcard;
    }

    public function allows(string $permission): bool
    {
        if ($permission === PermissionCatalog::SUPERADMIN_ATTRIBUTE) {
            return $this->isSuperadmin;
        }

        if ($permission === PermissionCatalog::WILDCARD) {
            return $this->isSuperadmin || $this->hasWildcard;
        }

        return $this->granted[$permission] ?? false;
    }

    /**
     * @param list<string> $permissions
     */
    public function allowsAll(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (!$this->allows($permission)) {
                return false;
            }
        }

        return true;
    }

    public function canGrant(string $permission): bool
    {
        $key = trim($permission);

        if ($key === PermissionCatalog::WILDCARD) {
            return $this->isSuperadmin;
        }

        $definition = PermissionCatalog::get($key);
        if ($definition === null) {
            return false;
        }

        if ($this->isSuperadmin) {
            return true;
        }

        if (!$definition->assignableByNonSuperadmin) {
            return false;
        }

        return $this->allows($key);
    }

    /**
     * @return list<string>
     */
    public function allKeys(): array
    {
        $keys = array_keys($this->granted);
        sort($keys);

        return $keys;
    }
}
