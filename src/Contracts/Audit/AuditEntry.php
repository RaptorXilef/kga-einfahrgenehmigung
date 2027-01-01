<?php

declare(strict_types=1);

namespace App\Contracts\Audit;

final readonly class AuditEntry
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $action,
        public AuditActor $actor,
        public ?string $targetType = null,
        public ?string $targetId = null,
        public array $context = [],
        public ?string $ipAddress = null,
        public bool $isSuperadminEvent = false,
    ) {
    }

    public function isSuperadminScoped(): bool
    {
        return $this->isSuperadminEvent || $this->actor->isSuperadminActor();
    }
}
