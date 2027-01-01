<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\AntiSpam;

interface DnsMxCheckerInterface
{
    public function hasValidMailHost(string $domain): bool;
}
