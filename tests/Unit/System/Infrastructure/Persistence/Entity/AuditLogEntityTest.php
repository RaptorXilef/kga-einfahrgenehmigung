<?php

declare(strict_types=1);

namespace App\Tests\Unit\System\Infrastructure\Persistence\Entity;

use App\System\Infrastructure\Persistence\Entity\AuditLogEntity;
use PHPUnit\Framework\TestCase;

final class AuditLogEntityTest extends TestCase
{
    public function testExposesSnapshotFieldsUtcTimestampAndPrettyContext(): void
    {
        $berlinTime = new \DateTimeImmutable('2027-01-02 00:30:00', new \DateTimeZone('Europe/Berlin'));
        $entity = new AuditLogEntity(
            id: '00000000-0000-4000-8000-000000000301',
            occurredAt: $berlinTime,
            action: 'user.created',
            actorType: 'staff',
            actorUserId: '00000000-0000-4000-8000-000000000010',
            actorUsername: 'sachbearbeiter',
            actorRoleId: 'role_support',
            actorRoleName: 'Sachbearbeitung',
            isSuperadminEvent: false,
            targetType: 'user',
            targetId: '00000000-0000-4000-8000-000000000099',
            ipAddress: '127.0.0.1',
            contextJson: ['username' => 'neu'],
        );

        self::assertSame('00000000-0000-4000-8000-000000000301', $entity->getId());
        self::assertSame('2027-01-01 23:30:00', $entity->getOccurredAt()->format('Y-m-d H:i:s'));
        self::assertSame('UTC', $entity->getOccurredAtUtc()->getTimezone()->getName());
        self::assertSame('2027-01-01 23:30:00', $entity->getOccurredAtUtc()->format('Y-m-d H:i:s'));
        self::assertSame('user.created', $entity->getAction());
        self::assertSame('staff', $entity->getActorType());
        self::assertSame('Mitarbeitende', $entity->getActorTypeLabel());
        self::assertSame('00000000-0000-4000-8000-000000000010', $entity->getActorUserId());
        self::assertSame('sachbearbeiter', $entity->getActorUsername());
        self::assertSame('role_support', $entity->getActorRoleId());
        self::assertSame('Sachbearbeitung', $entity->getActorRoleName());
        self::assertFalse($entity->isSuperadminEvent());
        self::assertSame('user', $entity->getTargetType());
        self::assertSame('00000000-0000-4000-8000-000000000099', $entity->getTargetId());
        self::assertSame('127.0.0.1', $entity->getIpAddress());
        self::assertSame(['username' => 'neu'], $entity->getContextJson());
        self::assertStringContainsString('"username": "neu"', (string) $entity->getPrettyContext());
    }

    public function testReturnsNullPrettyContextAndFallbackLabelForUnknownActorType(): void
    {
        $entity = new AuditLogEntity(
            id: '00000000-0000-4000-8000-000000000302',
            occurredAt: new \DateTimeImmutable('2027-01-01 10:00:00', new \DateTimeZone('UTC')),
            action: 'auth.logout',
            actorType: 'custom_legacy',
            actorUserId: null,
            actorUsername: null,
            actorRoleId: null,
            actorRoleName: null,
            isSuperadminEvent: false,
            targetType: null,
            targetId: null,
            ipAddress: null,
            contextJson: [],
        );

        self::assertSame('custom_legacy', $entity->getActorTypeLabel());
        self::assertNull($entity->getPrettyContext());
    }
}
