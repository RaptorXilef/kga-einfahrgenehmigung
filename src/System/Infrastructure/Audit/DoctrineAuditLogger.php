<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Audit;

use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\SharedKernel\Domain\ClockInterface;
use App\System\Domain\AuditContextRedactor;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Uid\Uuid;

final readonly class DoctrineAuditLogger implements AuditLoggerInterface
{
    public function __construct(
        private Connection $connection,
        private ClockInterface $clock,
        private RequestStack $requestStack,
    ) {
    }

    public function log(AuditEntry $entry): void
    {
        $occurredAtUtc = $this->clock->now()
            ->setTimezone(new \DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');

        $resolvedIp = $entry->ipAddress ?? $this->requestStack->getMainRequest()?->getClientIp();
        $sanitizedContext = AuditContextRedactor::redact($entry->context);
        $encodedContext = $sanitizedContext !== []
            ? json_encode($sanitizedContext, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            : null;

        $this->connection->insert(
            'audit_logs',
            [
                'id' => Uuid::v4()->toRfc4122(),
                'occurred_at' => $occurredAtUtc,
                'action' => $this->truncateRequired($entry->action, 100),
                'actor_type' => $this->truncateRequired($entry->actor->type->value, 24),
                'actor_user_id' => $this->truncateNullable($entry->actor->userId, 36),
                'actor_username' => $this->truncateNullable($entry->actor->username, 80),
                'actor_role_id' => $this->truncateNullable($entry->actor->roleId, 64),
                'actor_role_name' => $this->truncateNullable($entry->actor->roleName, 100),
                'is_superadmin_event' => $entry->isSuperadminScoped(),
                'target_type' => $this->truncateNullable($entry->targetType, 64),
                'target_id' => $this->truncateNullable($entry->targetId, 80),
                'ip_address' => $this->truncateNullable($resolvedIp, 45),
                'context_json' => $encodedContext,
            ],
            [
                'id' => ParameterType::STRING,
                'occurred_at' => ParameterType::STRING,
                'action' => ParameterType::STRING,
                'actor_type' => ParameterType::STRING,
                'actor_user_id' => ParameterType::STRING,
                'actor_username' => ParameterType::STRING,
                'actor_role_id' => ParameterType::STRING,
                'actor_role_name' => ParameterType::STRING,
                'is_superadmin_event' => ParameterType::BOOLEAN,
                'target_type' => ParameterType::STRING,
                'target_id' => ParameterType::STRING,
                'ip_address' => ParameterType::STRING,
                'context_json' => ParameterType::STRING,
            ],
        );
    }

    private function truncateRequired(string $value, int $maxLength): string
    {
        $trimmed = trim($value);
        if (mb_strlen($trimmed, 'UTF-8') <= $maxLength) {
            return $trimmed;
        }

        return mb_substr($trimmed, 0, $maxLength, 'UTF-8');
    }

    private function truncateNullable(?string $value, int $maxLength): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        if (mb_strlen($trimmed, 'UTF-8') <= $maxLength) {
            return $trimmed;
        }

        return mb_substr($trimmed, 0, $maxLength, 'UTF-8');
    }
}
