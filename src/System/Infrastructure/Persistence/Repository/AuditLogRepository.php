<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Persistence\Repository;

use App\SharedKernel\Domain\Time\AppTimezone;
use App\System\Domain\AuditLogFilter;
use App\System\Infrastructure\Persistence\Entity\AuditLogEntity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AuditLogEntity>
 */
class AuditLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AuditLogEntity::class);
    }

    /**
     * @return array{items: list<AuditLogEntity>, total: int}
     */
    public function findPaginated(AuditLogFilter $filter): array
    {
        $countQb = $this->createQueryBuilder('a')
            ->select('COUNT(a.id)');
        $this->applyFilter($countQb, $filter);
        $total = (int) $countQb->getQuery()->getSingleScalarResult();

        $itemsQb = $this->createQueryBuilder('a')
            ->orderBy('a.occurredAt', 'DESC')
            ->addOrderBy('a.id', 'DESC')
            ->setFirstResult($filter->offset())
            ->setMaxResults($filter->perPage);
        $this->applyFilter($itemsQb, $filter);

        /** @var list<AuditLogEntity> $items */
        $items = $itemsQb->getQuery()->getResult();

        return [
            'items' => $items,
            'total' => $total,
        ];
    }

    /**
     * Populates the role filter dropdown purely from audit_logs snapshots so System has
     * zero cross-slice dependency on Identity and deleted historical roles stay filterable.
     *
     * @return list<array{id: string, name: string}>
     */
    public function findDistinctRoles(bool $includeSuperadmin): array
    {
        $sql = 'SELECT DISTINCT actor_role_id, actor_role_name FROM audit_logs WHERE actor_role_id IS NOT NULL';
        if (!$includeSuperadmin) {
            $sql .= ' AND is_superadmin_event = 0';
        }
        $sql .= ' ORDER BY actor_role_name ASC, actor_role_id ASC';

        $rows = $this->getEntityManager()->getConnection()->fetchAllAssociative($sql);
        $byId = [];

        foreach ($rows as $row) {
            $roleId = isset($row['actor_role_id']) && is_string($row['actor_role_id']) ? trim($row['actor_role_id']) : '';
            if ($roleId === '') {
                continue;
            }

            $roleName = isset($row['actor_role_name']) && is_string($row['actor_role_name']) && trim($row['actor_role_name']) !== ''
                ? trim($row['actor_role_name'])
                : $roleId;

            $byId[$roleId] ??= [
                'id' => $roleId,
                'name' => $roleName,
            ];
        }

        return array_values($byId);
    }

    /**
     * @return list<string>
     */
    public function findDistinctActions(bool $includeSuperadmin): array
    {
        $sql = 'SELECT DISTINCT action FROM audit_logs';
        if (!$includeSuperadmin) {
            $sql .= ' WHERE is_superadmin_event = 0';
        }
        $sql .= ' ORDER BY action ASC';

        $rows = $this->getEntityManager()->getConnection()->fetchFirstColumn($sql);
        $actions = [];
        foreach ($rows as $value) {
            if (is_string($value) && $value !== '') {
                $actions[] = $value;
            }
        }

        return $actions;
    }

    private function applyFilter(QueryBuilder $qb, AuditLogFilter $filter): void
    {
        if (!$filter->includeSuperadmin) {
            $qb->andWhere('a.isSuperadminEvent = :superadminFlag')
                ->setParameter('superadminFlag', false);
        }

        if ($filter->action !== null) {
            $qb->andWhere('a.action = :action')
                ->setParameter('action', $filter->action);
        }

        if ($filter->actorType !== null) {
            $qb->andWhere('a.actorType = :actorType')
                ->setParameter('actorType', $filter->actorType->value);
        }

        if ($filter->actorRoleId !== null) {
            $qb->andWhere('a.actorRoleId = :actorRoleId')
                ->setParameter('actorRoleId', $filter->actorRoleId);
        }

        if ($filter->dateFrom !== null) {
            $fromUtc = (new \DateTimeImmutable($filter->dateFrom.' 00:00:00', AppTimezone::default()))
                ->setTimezone(new \DateTimeZone('UTC'));
            $qb->andWhere('a.occurredAt >= :dateFromUtc')
                ->setParameter('dateFromUtc', $fromUtc);
        }

        if ($filter->dateTo !== null) {
            $toExclusiveUtc = (new \DateTimeImmutable($filter->dateTo.' 00:00:00', AppTimezone::default()))
                ->modify('+1 day')
                ->setTimezone(new \DateTimeZone('UTC'));
            $qb->andWhere('a.occurredAt < :dateToExclusiveUtc')
                ->setParameter('dateToExclusiveUtc', $toExclusiveUtc);
        }

        if ($filter->search !== null) {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filter->search, 'UTF-8'));
            $qb->andWhere(
                "LOWER(a.action) LIKE :search ESCAPE '!' "
                ."OR LOWER(COALESCE(a.actorUsername, '')) LIKE :search ESCAPE '!' "
                ."OR LOWER(COALESCE(a.actorRoleName, '')) LIKE :search ESCAPE '!' "
                ."OR LOWER(COALESCE(a.targetId, '')) LIKE :search ESCAPE '!'",
            )->setParameter('search', '%'.$escaped.'%');
        }
    }
}
