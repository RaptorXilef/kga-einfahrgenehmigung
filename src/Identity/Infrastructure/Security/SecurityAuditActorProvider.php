<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Contracts\Audit\AuditActor;
use App\Contracts\Audit\CurrentAuditActorProviderInterface;
use Symfony\Bundle\SecurityBundle\Security;

final readonly class SecurityAuditActorProvider implements CurrentAuditActorProviderInterface
{
    public function __construct(
        private Security $security,
    ) {
    }

    public function currentActor(): AuditActor
    {
        $user = $this->security->getUser();
        if ($user instanceof SecurityUser) {
            return $user->toAuditActor();
        }

        return AuditActor::anonymous();
    }
}
