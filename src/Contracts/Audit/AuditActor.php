<?php

declare(strict_types=1);

namespace App\Contracts\Audit;

final readonly class AuditActor
{
    public function __construct(
        public AuditActorType $type,
        public ?string $userId = null,
        public ?string $username = null,
        public ?string $roleId = null,
        public ?string $roleName = null,
        public bool $isSuperadmin = false,
    ) {
    }

    public static function staff(
        string $userId,
        string $username,
        ?string $roleId,
        ?string $roleName,
        bool $isSuperadmin = false,
    ): self {
        return new self(
            type: $isSuperadmin ? AuditActorType::SUPERADMIN : AuditActorType::STAFF,
            userId: $userId,
            username: $username,
            roleId: $roleId,
            roleName: $roleName,
            isSuperadmin: $isSuperadmin,
        );
    }

    public static function anonymous(?string $username = null): self
    {
        return new self(
            type: AuditActorType::ANONYMOUS,
            username: $username,
        );
    }

    public static function systemCron(string $source = 'cli'): self
    {
        return new self(
            type: AuditActorType::SYSTEM_CRON,
            username: $source,
        );
    }

    public function isSuperadminActor(): bool
    {
        return $this->isSuperadmin || $this->type === AuditActorType::SUPERADMIN;
    }
}
