<?php

declare(strict_types=1);

namespace App\Contracts\Audit;

interface CurrentAuditActorProviderInterface
{
    public function currentActor(): AuditActor;
}
