<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Persistence\Repository;

use App\Permit\Infrastructure\Persistence\Entity\PendingPermitVerificationEntity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PendingPermitVerificationEntity>
 */
final class PendingPermitVerificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PendingPermitVerificationEntity::class);
    }

    public function findValidByTokenHash(
        string $tokenHash,
        \DateTimeImmutable $now,
    ): ?PendingPermitVerificationEntity {
        $utcNow = $now->setTimezone(new \DateTimeZone('UTC'));

        /** @var PendingPermitVerificationEntity|null $entity */
        $entity = $this->createQueryBuilder('v')
            ->where('v.tokenHash = :tokenHash')
            ->andWhere('v.expiresAt > :now')
            ->setParameter('tokenHash', $tokenHash)
            ->setParameter('now', $utcNow)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $entity;
    }

    public function findValidByShortCodeHash(
        string $shortCodeHash,
        \DateTimeImmutable $now,
    ): ?PendingPermitVerificationEntity {
        $utcNow = $now->setTimezone(new \DateTimeZone('UTC'));

        /** @var PendingPermitVerificationEntity|null $entity */
        $entity = $this->createQueryBuilder('v')
            ->where('v.shortCodeHash = :shortCodeHash')
            ->andWhere('v.expiresAt > :now')
            ->setParameter('shortCodeHash', $shortCodeHash)
            ->setParameter('now', $utcNow)
            ->orderBy('v.createdAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $entity;
    }

    /**
     * @param list<string> $emailBlindIndexes
     */
    public function findValidPendingByShortCodeAndEmailBlindIndexes(
        string $shortCodeHash,
        array $emailBlindIndexes,
        \DateTimeImmutable $now,
    ): ?PendingPermitVerificationEntity {
        if ($emailBlindIndexes === []) {
            return null;
        }

        $utcNow = $now->setTimezone(new \DateTimeZone('UTC'));

        /** @var PendingPermitVerificationEntity|null $entity */
        $entity = $this->createQueryBuilder('v')
            ->where('v.shortCodeHash = :shortCodeHash')
            ->andWhere('v.emailBlindIndex IN (:emailBlindIndexes)')
            ->andWhere('v.stage = :stage')
            ->andWhere('v.expiresAt > :now')
            ->setParameter('shortCodeHash', $shortCodeHash)
            ->setParameter('emailBlindIndexes', $emailBlindIndexes)
            ->setParameter('stage', PendingPermitVerificationEntity::STAGE_PENDING)
            ->setParameter('now', $utcNow)
            ->orderBy('v.createdAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $entity;
    }

    public function deleteExpiredBefore(\DateTimeImmutable $cutoff): int
    {
        $utcCutoff = $cutoff->setTimezone(new \DateTimeZone('UTC'));

        /** @var int|numeric-string $deleted */
        $deleted = $this->createQueryBuilder('v')
            ->delete()
            ->where('v.expiresAt <= :cutoff')
            ->setParameter('cutoff', $utcCutoff)
            ->getQuery()
            ->execute();

        return (int) $deleted;
    }

    /**
     * @param list<string> $emailBlindIndexes
     */
    public function countRecentByEmailBlindIndexes(
        array $emailBlindIndexes,
        \DateTimeImmutable $since,
    ): int {
        if ($emailBlindIndexes === []) {
            return 0;
        }

        $utcSince = $since->setTimezone(new \DateTimeZone('UTC'));

        return (int) $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->where('v.emailBlindIndex IN (:blindIndexes)')
            ->andWhere('v.createdAt >= :since')
            ->setParameter('blindIndexes', $emailBlindIndexes)
            ->setParameter('since', $utcSince)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function save(PendingPermitVerificationEntity $entity): void
    {
        $em = $this->getEntityManager();
        $em->persist($entity);
        $em->flush();
    }

    public function remove(PendingPermitVerificationEntity $entity): void
    {
        $em = $this->getEntityManager();
        $em->remove($entity);
        $em->flush();
    }
}
