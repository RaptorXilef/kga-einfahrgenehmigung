<?php

declare(strict_types=1);

namespace App\Identity\Domain;

final readonly class PermissionDefinition
{
    /**
     * @param list<string> $impliedKeys
     */
    public function __construct(
        public string $key,
        public string $group,
        public string $label,
        public string $hint,
        public bool $assignableByNonSuperadmin = true,
        public array $impliedKeys = [],
    ) {
    }
}
