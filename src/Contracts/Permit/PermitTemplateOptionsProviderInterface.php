<?php

declare(strict_types=1);

namespace App\Contracts\Permit;

interface PermitTemplateOptionsProviderInterface
{
    /**
     * @return list<PermitTemplateOption>
     */
    public function allOptions(): array;

    public function hasKey(string $key): bool;
}
