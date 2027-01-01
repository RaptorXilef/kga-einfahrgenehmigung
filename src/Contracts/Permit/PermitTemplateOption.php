<?php

declare(strict_types=1);

namespace App\Contracts\Permit;

final readonly class PermitTemplateOption
{
    public function __construct(
        public string $key,
        public string $label,
        public bool $isPublic,
    ) {
    }
}
