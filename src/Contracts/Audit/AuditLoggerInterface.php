<?php

declare(strict_types=1);

namespace App\Contracts\Audit;

interface AuditLoggerInterface
{
    public function log(AuditEntry $entry): void;
}
