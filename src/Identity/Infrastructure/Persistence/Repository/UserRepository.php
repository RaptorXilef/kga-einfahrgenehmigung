<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Persistence\Repository;

use App\Identity\Domain\Username;
use App\Identity\Infrastructure\Persistence\Entity\UserEntity;
use App\Identity\Infrastructure\Persistence\Entity\UserPasskeyEntity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserEntity>
 */
final class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserEntity::class);
    }

    public function findByIdWithRole(string $id): ?UserEntity
    {
        /** @var UserEntity|null $user */
        $user = $this->createQueryBuilder('u')
            ->addSelect('r')
            ->innerJoin('u.role', 'r')
            ->where('u.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();

        return $user;
    }

    /**
     * Loads a user, role, and passkey count in a single SQL query (zero N+1 overhead).
     *
     * @return array{user: UserEntity, passkeyCount: int}|null
     */
    public function findByIdWithRoleAndPasskeyCount(string $id): ?array
    {
        /** @var array{0: UserEntity, passkeyCount: int|string}|null $row */
        $row = $this->createQueryBuilder('u')
            ->addSelect('r')
            ->addSelect('(SELECT COUNT(p.id) FROM '.UserPasskeyEntity::class.' p WHERE p.user = u) AS passkeyCount')
            ->innerJoin('u.role', 'r')
            ->where('u.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();

        if ($row === null) {
            return null;
        }

        return [
            'user' => $row[0],
            'passkeyCount' => (int) $row['passkeyCount'],
        ];
    }

    public function findByLoginIdentifierWithRole(string $identifier): ?UserEntity
    {
        $normalized = Username::normalize($identifier);
        if ($normalized === '') {
            return null;
        }

        /** @var UserEntity|null $user */
        $user = $this->createQueryBuilder('u')
            ->addSelect('r')
            ->innerJoin('u.role', 'r')
            ->where('u.usernameNormalized = :normalized OR u.email = :normalized')
            ->setParameter('normalized', $normalized)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $user;
    }

    /**
     * Loads a user by login identifier with role and passkey count in a single SQL query.
     *
     * @return array{user: UserEntity, passkeyCount: int}|null
     */
    public function findByLoginIdentifierWithRoleAndPasskeyCount(string $identifier): ?array
    {
        $normalized = Username::normalize($identifier);
        if ($normalized === '') {
            return null;
        }

        /** @var array{0: UserEntity, passkeyCount: int|string}|null $row */
        $row = $this->createQueryBuilder('u')
            ->addSelect('r')
            ->addSelect('(SELECT COUNT(p.id) FROM '.UserPasskeyEntity::class.' p WHERE p.user = u) AS passkeyCount')
            ->innerJoin('u.role', 'r')
            ->where('u.usernameNormalized = :normalized OR u.email = :normalized')
            ->setParameter('normalized', $normalized)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        if ($row === null) {
            return null;
        }

        return [
            'user' => $row[0],
            'passkeyCount' => (int) $row['passkeyCount'],
        ];
    }

    public function existsByUsernameNormalized(string $normalized, ?string $excludeUserId = null): bool
    {
        $qb = $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.usernameNormalized = :normalized')
            ->setParameter('normalized', $normalized);

        if ($excludeUserId !== null) {
            $qb->andWhere('u.id != :excludeId')
                ->setParameter('excludeId', $excludeUserId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    public function existsByEmail(string $normalizedEmail, ?string $excludeUserId = null): bool
    {
        $qb = $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.email = :email')
            ->setParameter('email', mb_strtolower(trim($normalizedEmail), 'UTF-8'));

        if ($excludeUserId !== null) {
            $qb->andWhere('u.id != :excludeId')
                ->setParameter('excludeId', $excludeUserId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    /**
     * @return list<UserEntity>
     */
    public function findFilteredWithRoles(string $search = '', string $roleId = '', string $status = ''): array
    {
        $qb = $this->createQueryBuilder('u')
            ->addSelect('r')
            ->innerJoin('u.role', 'r')
            ->orderBy('u.isSuperadmin', 'DESC')
            ->addOrderBy('u.username', 'ASC');

        $trimmedSearch = trim($search);
        if ($trimmedSearch !== '') {
            $qb->andWhere("u.usernameNormalized LIKE :search OR LOWER(COALESCE(u.email, '')) LIKE :search")
                ->setParameter('search', '%'.mb_strtolower($trimmedSearch, 'UTF-8').'%');
        }

        if ($roleId !== '') {
            $qb->andWhere('r.id = :roleId')
                ->setParameter('roleId', $roleId);
        }

        if ($status === 'active') {
            $qb->andWhere('u.isActive = :isActive')
                ->setParameter('isActive', true);
        } elseif ($status === 'inactive') {
            $qb->andWhere('u.isActive = :isActive')
                ->setParameter('isActive', false);
        }

        /** @var list<UserEntity> $users */
        $users = $qb->getQuery()->getResult();

        return $users;
    }

    public function countActiveSuperadmins(): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.isSuperadmin = :superadmin')
            ->andWhere('u.isActive = :active')
            ->setParameter('superadmin', true)
            ->setParameter('active', true)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countAll(): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countActive(): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.isActive = :active')
            ->setParameter('active', true)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function save(UserEntity $user): void
    {
        $em = $this->getEntityManager();
        $em->persist($user);
        $em->flush();
    }

    public function remove(UserEntity $user): void
    {
        $em = $this->getEntityManager();
        $em->remove($user);
        $em->flush();
    }
}
