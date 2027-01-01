<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Persistence\Repository;

use App\Permit\Infrastructure\Persistence\Entity\HistoryAccessTokenEntity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<HistoryAccessTokenEntity>
 */
final class HistoryAccessTokenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HistoryAccessTokenEntity::class);
    }

    public function save(HistoryAccessTokenEntity $token): void
    {
        $em = $this->getEntityManager();
        $em->persist($token);
        $em->flush();
    }

    /**
     * Atomically claims a single-use, unexpired magic-link token and returns its bound email blind index.
     * Uses a conditional DBAL UPDATE so concurrent double-clicks cannot consume the same token twice.
     */
    public function consumeAtomically(string $tokenHash, \DateTimeImmutable $now): ?string
    {
        $nowUtcStr = $now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $connection = $this->getEntityManager()->getConnection();

        $affectedRows = $connection->executeStatement(
            'UPDATE history_access_tokens '
            .'SET consumed_at = :nowUtc '
            .'WHERE token_hash = :tokenHash AND consumed_at IS NULL AND expires_at > :nowUtc',
            [
                'nowUtc' => $nowUtcStr,
                'tokenHash' => $tokenHash,
            ],
        );

        if ((int) $affectedRows !== 1) {
            return null;
        }

        $emailBlindIndex = $connection->fetchOne(
            'SELECT email_blind_index FROM history_access_tokens WHERE token_hash = :tokenHash',
            [
                'tokenHash' => $tokenHash,
            ],
        );

        if (!is_string($emailBlindIndex) || trim($emailBlindIndex) === '') {
            return null;
        }

        return $emailBlindIndex;
    }

    public function deleteExpired(\DateTimeImmutable $now): int
    {
        $nowUtcStr = $now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');

        return (int) $this->getEntityManager()->getConnection()->executeStatement(
            'DELETE FROM history_access_tokens WHERE expires_at <= :nowUtc',
            [
                'nowUtc' => $nowUtcStr,
            ],
        );
    }
}
