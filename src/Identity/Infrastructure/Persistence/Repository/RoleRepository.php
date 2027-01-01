<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Persistence\Repository;

use App\Identity\Infrastructure\Persistence\Entity\RoleEntity;
use App\Identity\Infrastructure\Persistence\Entity\UserEntity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RoleEntity>
 */
final class RoleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RoleEntity::class);
    }

    public function findById(string $id): ?RoleEntity
    {
        return $this->find($id);
    }

    public function existsByName(string $name, ?string $excludeRoleId = null): bool
    {
        $qb = $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('LOWER(r.name) = :name')
            ->setParameter('name', mb_strtolower(trim($name), 'UTF-8'));

        if ($excludeRoleId !== null) {
            $qb->andWhere('r.id != :excludeId')
                ->setParameter('excludeId', $excludeRoleId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    /**
     * @return list<RoleEntity>
     */
    public function findAllOrdered(): array
    {
        /** @var list<RoleEntity> $roles */
        $roles = $this->createQueryBuilder('r')
            ->orderBy('r.isSystem', 'DESC')
            ->addOrderBy('r.name', 'ASC')
            ->getQuery()
            ->getResult();

        return $roles;
    }

    /**
     * @return list<array{role: RoleEntity, userCount: int}>
     */
    public function findAllWithUserCounts(): array
    {
        /** @var list<array{0: RoleEntity, userCount: int|numeric-string}> $rows */
        $rows = $this->createQueryBuilder('r')
            ->select('r', 'COUNT(u.id) AS userCount')
            ->leftJoin(UserEntity::class, 'u', 'ON', 'u.role = r')
            ->groupBy('r.id')
            ->orderBy('r.isSystem', 'DESC')
            ->addOrderBy('r.name', 'ASC')
            ->getQuery()
            ->getResult();

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'role' => $row[0],
                'userCount' => (int) $row['userCount'],
            ];
        }

        return $result;
    }

    public function countAssignedUsers(string $roleId): int
    {
        return (int) $this->getEntityManager()->createQueryBuilder()
            ->select('COUNT(u.id)')
            ->from(UserEntity::class, 'u')
            ->where('u.role = :roleId')
            ->setParameter('roleId', $roleId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countAll(): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function save(RoleEntity $role): void
    {
        $em = $this->getEntityManager();
        $em->persist($role);
        $em->flush();
    }

    public function remove(RoleEntity $role): void
    {
        $em = $this->getEntityManager();
        $em->remove($role);
        $em->flush();
    }
}
