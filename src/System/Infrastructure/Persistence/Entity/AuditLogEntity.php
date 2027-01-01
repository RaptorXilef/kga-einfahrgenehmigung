<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Persistence\Entity;

use App\Contracts\Audit\AuditActorType;
use App\System\Infrastructure\Persistence\Repository\AuditLogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AuditLogRepository::class)]
#[ORM\Table(name: 'audit_logs')]
#[ORM\Index(name: 'idx_audit_logs_occurred_at', columns: ['occurred_at'])]
#[ORM\Index(name: 'idx_audit_logs_action', columns: ['action'])]
#[ORM\Index(name: 'idx_audit_logs_actor_type', columns: ['actor_type'])]
#[ORM\Index(name: 'idx_audit_logs_actor_user_id', columns: ['actor_user_id'])]
#[ORM\Index(name: 'idx_audit_logs_actor_role_id', columns: ['actor_role_id'])]
#[ORM\Index(name: 'idx_audit_logs_sa_occurred', columns: ['is_superadmin_event', 'occurred_at'])]
class AuditLogEntity
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', type: Types::STRING, length: 36)]
    private string $id;

    #[ORM\Column(name: 'occurred_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $occurredAt;

    #[ORM\Column(name: 'action', type: Types::STRING, length: 100)]
    private string $action;

    #[ORM\Column(name: 'actor_type', type: Types::STRING, length: 24)]
    private string $actorType;

    #[ORM\Column(name: 'actor_user_id', type: Types::STRING, length: 36, nullable: true)]
    private ?string $actorUserId;

    #[ORM\Column(name: 'actor_username', type: Types::STRING, length: 80, nullable: true)]
    private ?string $actorUsername;

    #[ORM\Column(name: 'actor_role_id', type: Types::STRING, length: 64, nullable: true)]
    private ?string $actorRoleId;

    #[ORM\Column(name: 'actor_role_name', type: Types::STRING, length: 100, nullable: true)]
    private ?string $actorRoleName;

    #[ORM\Column(name: 'is_superadmin_event', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $isSuperadminEvent;

    #[ORM\Column(name: 'target_type', type: Types::STRING, length: 64, nullable: true)]
    private ?string $targetType;

    #[ORM\Column(name: 'target_id', type: Types::STRING, length: 80, nullable: true)]
    private ?string $targetId;

    #[ORM\Column(name: 'ip_address', type: Types::STRING, length: 45, nullable: true)]
    private ?string $ipAddress;

    /** @var array<string, mixed>|null */
    #[ORM\Column(name: 'context_json', type: Types::JSON, nullable: true)]
    private ?array $contextJson;

    /**
     * @param array<string, mixed>|null $contextJson
     */
    public function __construct(
        string $id,
        \DateTimeImmutable $occurredAt,
        string $action,
        string $actorType,
        ?string $actorUserId,
        ?string $actorUsername,
        ?string $actorRoleId,
        ?string $actorRoleName,
        bool $isSuperadminEvent,
        ?string $targetType,
        ?string $targetId,
        ?string $ipAddress,
        ?array $contextJson,
    ) {
        $this->id = $id;
        $this->occurredAt = $occurredAt->setTimezone(new \DateTimeZone('UTC'));
        $this->action = $action;
        $this->actorType = $actorType;
        $this->actorUserId = $actorUserId;
        $this->actorUsername = $actorUsername;
        $this->actorRoleId = $actorRoleId;
        $this->actorRoleName = $actorRoleName;
        $this->isSuperadminEvent = $isSuperadminEvent;
        $this->targetType = $targetType;
        $this->targetId = $targetId;
        $this->ipAddress = $ipAddress;
        $this->contextJson = $contextJson;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOccurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function getOccurredAtUtc(): \DateTimeImmutable
    {
        return new \DateTimeImmutable($this->occurredAt->format('Y-m-d H:i:s'), new \DateTimeZone('UTC'));
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getActorType(): string
    {
        return $this->actorType;
    }

    public function getActorTypeLabel(): string
    {
        return AuditActorType::tryFrom($this->actorType)?->label() ?? $this->actorType;
    }

    public function getActorUserId(): ?string
    {
        return $this->actorUserId;
    }

    public function getActorUsername(): ?string
    {
        return $this->actorUsername;
    }

    public function getActorRoleId(): ?string
    {
        return $this->actorRoleId;
    }

    public function getActorRoleName(): ?string
    {
        return $this->actorRoleName;
    }

    public function isSuperadminEvent(): bool
    {
        return $this->isSuperadminEvent;
    }

    public function getTargetType(): ?string
    {
        return $this->targetType;
    }

    public function getTargetId(): ?string
    {
        return $this->targetId;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getContextJson(): ?array
    {
        return $this->contextJson;
    }

    public function getPrettyContext(): ?string
    {
        if ($this->contextJson === null || $this->contextJson === []) {
            return null;
        }

        $encoded = json_encode($this->contextJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return is_string($encoded) ? $encoded : null;
    }
}
