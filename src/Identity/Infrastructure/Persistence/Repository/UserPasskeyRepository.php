<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Persistence\Repository;

use App\Identity\Infrastructure\Persistence\Entity\UserPasskeyEntity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserPasskeyEntity>
 */
final class UserPasskeyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserPasskeyEntity::class);
    }

    /**
     * @return list<UserPasskeyEntity>
     */
    public function findByUserIdOrdered(string $userId): array
    {
        /** @var list<UserPasskeyEntity> $passkeys */
        $passkeys = $this->createQueryBuilder('p')
            ->where('IDENTITY(p.user) = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('p.createdAt', 'DESC')
            ->addOrderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult();

        return $passkeys;
    }

    public function findByIdForUser(string $id, string $userId): ?UserPasskeyEntity
    {
        /** @var UserPasskeyEntity|null $passkey */
        $passkey = $this->createQueryBuilder('p')
            ->where('p.id = :id')
            ->andWhere('IDENTITY(p.user) = :userId')
            ->setParameter('id', $id)
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getOneOrNullResult();

        return $passkey;
    }

    public function findByCredentialIdHashWithUserAndRole(string $credentialIdHash): ?UserPasskeyEntity
    {
        /** @var UserPasskeyEntity|null $passkey */
        $passkey = $this->createQueryBuilder('p')
            ->addSelect('u', 'r')
            ->innerJoin('p.user', 'u')
            ->innerJoin('u.role', 'r')
            ->where('p.credentialIdHash = :hash')
            ->setParameter('hash', $credentialIdHash)
            ->getQuery()
            ->getOneOrNullResult();

        return $passkey;
    }

    public function countForUser(string $userId): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('IDENTITY(p.user) = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function save(UserPasskeyEntity $passkey): void
    {
        $em = $this->getEntityManager();
        $em->persist($passkey);
        $em->flush();
    }

    public function remove(UserPasskeyEntity $passkey): void
    {
        $em = $this->getEntityManager();
        $em->remove($passkey);
        $em->flush();
    }
}
