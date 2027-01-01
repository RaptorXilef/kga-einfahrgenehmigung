<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Persistence\Repository;

use App\Permit\Infrastructure\Persistence\Entity\DisposableEmailDomainEntity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DisposableEmailDomainEntity>
 */
final class DisposableEmailDomainRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DisposableEmailDomainEntity::class);
    }

    /**
     * Single indexed query for exact + parent candidate domains (zero N+1).
     *
     * @param list<string> $domains
     *
     * @return list<DisposableEmailDomainEntity>
     */
    public function findByDomains(array $domains): array
    {
        if ($domains === []) {
            return [];
        }

        /** @var list<DisposableEmailDomainEntity> $rows */
        $rows = $this->createQueryBuilder('d')
            ->where('d.domain IN (:domains)')
            ->setParameter('domains', $domains)
            ->getQuery()
            ->getResult();

        return $rows;
    }

    /**
     * @return array<string, DisposableEmailDomainEntity>
     */
    public function findAllIndexedByDomain(): array
    {
        /** @var list<DisposableEmailDomainEntity> $rows */
        $rows = $this->createQueryBuilder('d')
            ->getQuery()
            ->getResult();

        $indexed = [];
        foreach ($rows as $row) {
            $indexed[$row->getDomain()] = $row;
        }

        return $indexed;
    }

    public function save(DisposableEmailDomainEntity $entity): void
    {
        $em = $this->getEntityManager();
        $em->persist($entity);
        $em->flush();
    }
}
