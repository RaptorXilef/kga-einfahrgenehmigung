<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Persistence\Repository;

use App\Permit\Domain\PermitLifecycleState;
use App\Permit\Domain\PermitPaymentStatus;
use App\Permit\Infrastructure\Persistence\Entity\PermitEntity;
use App\SharedKernel\Domain\PermitCode;
use App\SharedKernel\Domain\PlotNumber;
use App\SharedKernel\Domain\Time\AppTimezone;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PermitEntity>
 */
final class PermitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PermitEntity::class);
    }

    public function findByCode(PermitCode $code): ?PermitEntity
    {
        /** @var PermitEntity|null $permit */
        $permit = $this->createQueryBuilder('p')
            ->where('p.code = :code')
            ->setParameter('code', $code->value())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $permit;
    }

    public function existsByCode(PermitCode $code): bool
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.code = :code')
            ->setParameter('code', $code->value())
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }

    /**
     * Rotation-safe indexed lookup for Kennzeichen -> Parzelle using BlindIndexInterface::computeAllForLookup().
     *
     * @param list<string> $blindIndexes
     *
     * @return list<PermitEntity>
     */
    public function findByLicensePlateBlindIndexes(array $blindIndexes): array
    {
        if ($blindIndexes === []) {
            return [];
        }

        /** @var list<PermitEntity> $permits */
        $permits = $this->createQueryBuilder('p')
            ->where('p.licensePlateBlindIndex IN (:blindIndexes)')
            ->setParameter('blindIndexes', $blindIndexes)
            ->orderBy('p.validUntil', 'DESC')
            ->addOrderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $permits;
    }

    /**
     * Fast indexed lookup for Parzelle -> alle Kennzeichen / Genehmigungen.
     *
     * @return list<PermitEntity>
     */
    public function findByPlotNumber(PlotNumber $plotNumber): array
    {
        /** @var list<PermitEntity> $permits */
        $permits = $this->createQueryBuilder('p')
            ->where('p.plotNumber = :plotNumber')
            ->setParameter('plotNumber', $plotNumber->toNormalized())
            ->orderBy('p.validUntil', 'DESC')
            ->addOrderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $permits;
    }

    /**
     * @param list<string> $blindIndexes
     *
     * @return list<PermitEntity>
     */
    public function findByEmailBlindIndexes(array $blindIndexes): array
    {
        if ($blindIndexes === []) {
            return [];
        }

        /** @var list<PermitEntity> $permits */
        $permits = $this->createQueryBuilder('p')
            ->where('p.emailBlindIndex IN (:blindIndexes)')
            ->setParameter('blindIndexes', $blindIndexes)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $permits;
    }

    /**
     * Loads all non-anonymized permits for the given email blind indexes in a single indexed query.
     *
     * @param list<string> $blindIndexes
     *
     * @return list<PermitEntity>
     */
    public function findNonAnonymizedByEmailBlindIndexes(array $blindIndexes): array
    {
        if ($blindIndexes === []) {
            return [];
        }

        /** @var list<PermitEntity> $permits */
        $permits = $this->createQueryBuilder('p')
            ->where('p.emailBlindIndex IN (:blindIndexes)')
            ->andWhere('p.isAnonymized = :notAnonymized')
            ->setParameter('blindIndexes', $blindIndexes)
            ->setParameter('notAnonymized', false)
            ->orderBy('p.createdAt', 'DESC')
            ->addOrderBy('p.id', 'DESC')
            ->getQuery()
            ->getResult();

        return $permits;
    }

    /**
     * Returns distinct email blind indexes matching at least one non-anonymized permit without decrypting PII.
     *
     * @param list<string> $blindIndexes
     *
     * @return list<string>
     */
    public function findDistinctEmailBlindIndexesForNonAnonymized(array $blindIndexes): array
    {
        if ($blindIndexes === []) {
            return [];
        }

        /** @var list<array{emailBlindIndex: string|null}> $rows */
        $rows = $this->createQueryBuilder('p')
            ->select('DISTINCT p.emailBlindIndex AS emailBlindIndex')
            ->where('p.emailBlindIndex IN (:blindIndexes)')
            ->andWhere('p.isAnonymized = :notAnonymized')
            ->setParameter('blindIndexes', $blindIndexes)
            ->setParameter('notAnonymized', false)
            ->getQuery()
            ->getArrayResult();

        $matched = [];
        foreach ($rows as $row) {
            $value = $row['emailBlindIndex'];
            if (is_string($value) && trim($value) !== '') {
                $matched[] = $value;
            }
        }

        return $matched;
    }

    /**
     * Checks for overlapping active, non-suspended permits sharing the same license plate blind index.
     * Safely returns false when $plateBlindIndexes is empty (plates are optional for LKW/Sharing).
     *
     * @param list<string> $plateBlindIndexes
     */
    public function existsOverlappingActivePermitForPlate(
        array $plateBlindIndexes,
        \DateTimeImmutable $validFrom,
        \DateTimeImmutable $validUntil,
        ?string $excludePermitId = null,
    ): bool {
        if ($plateBlindIndexes === []) {
            return false;
        }

        $berlinTz = AppTimezone::default();
        $fromDate = new \DateTimeImmutable($validFrom->setTimezone($berlinTz)->format('Y-m-d').' 00:00:00', $berlinTz);
        $untilDate = new \DateTimeImmutable($validUntil->setTimezone($berlinTz)->format('Y-m-d').' 00:00:00', $berlinTz);

        $qb = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.lifecycleState = :active')
            ->andWhere('p.isSuspended = :notSuspended')
            ->andWhere('p.licensePlateBlindIndex IN (:blindIndexes)')
            ->andWhere('p.validFrom <= :validUntil')
            ->andWhere('p.validUntil >= :validFrom')
            ->setParameter('active', PermitLifecycleState::ACTIVE->value)
            ->setParameter('notSuspended', false)
            ->setParameter('blindIndexes', $plateBlindIndexes)
            ->setParameter('validFrom', $fromDate, Types::DATE_IMMUTABLE)
            ->setParameter('validUntil', $untilDate, Types::DATE_IMMUTABLE);

        if ($excludePermitId !== null) {
            $qb->andWhere('p.id != :excludeId')
                ->setParameter('excludeId', $excludePermitId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    /**
     * Single indexed query matching either rotation-safe license plate blind indexes or exact permit code.
     *
     * @param list<string> $blindIndexes
     *
     * @return list<PermitEntity>
     */
    public function findByLicensePlateBlindIndexesOrCode(array $blindIndexes, ?PermitCode $code): array
    {
        if ($blindIndexes === [] && $code === null) {
            return [];
        }

        $qb = $this->createQueryBuilder('p');
        $orX = $qb->expr()->orX();

        if ($blindIndexes !== []) {
            $orX->add('p.licensePlateBlindIndex IN (:blindIndexes)');
            $qb->setParameter('blindIndexes', $blindIndexes);
        }

        if ($code !== null) {
            $orX->add('p.code = :code');
            $qb->setParameter('code', $code->value());
        }

        /** @var list<PermitEntity> $permits */
        $permits = $qb
            ->where($orX)
            ->orderBy('p.validUntil', 'DESC')
            ->addOrderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $permits;
    }

    /**
     * Single aggregate query for dashboard KPI summary (MariaDB/MySQL & SQLite compatible).
     *
     * @return array{activeToday: int, unpaidCount: int, suspendedCount: int, totalActive: int}
     */
    public function getDashboardSummary(\DateTimeImmutable $now): array
    {
        $todayBerlin = $now->setTimezone(AppTimezone::default())->format('Y-m-d');

        $sql = <<<'SQL'
            SELECT
                COUNT(CASE WHEN lifecycle_state = :active THEN 1 END) AS total_active,
                COUNT(CASE WHEN lifecycle_state = :active AND is_suspended = 0 AND valid_from <= :today AND valid_until >= :today THEN 1 END) AS active_today,
                COUNT(CASE WHEN lifecycle_state = :active AND payment_status = :unpaid THEN 1 END) AS unpaid_count,
                COUNT(CASE WHEN lifecycle_state = :active AND is_suspended = 1 THEN 1 END) AS suspended_count
            FROM permits
            SQL;

        /** @var array<string, mixed>|false $row */
        $row = $this->getEntityManager()->getConnection()->fetchAssociative($sql, [
            'active' => PermitLifecycleState::ACTIVE->value,
            'unpaid' => PermitPaymentStatus::UNPAID->value,
            'today' => $todayBerlin,
        ]);

        if (!is_array($row)) {
            return [
                'activeToday' => 0,
                'unpaidCount' => 0,
                'suspendedCount' => 0,
                'totalActive' => 0,
            ];
        }

        return [
            'activeToday' => is_numeric($row['active_today'] ?? null) ? (int) $row['active_today'] : 0,
            'unpaidCount' => is_numeric($row['unpaid_count'] ?? null) ? (int) $row['unpaid_count'] : 0,
            'suspendedCount' => is_numeric($row['suspended_count'] ?? null) ? (int) $row['suspended_count'] : 0,
            'totalActive' => is_numeric($row['total_active'] ?? null) ? (int) $row['total_active'] : 0,
        ];
    }

    public function findPaginated(PermitListFilter $filter): PermitListPage
    {
        $page = max(1, $filter->page);
        $perPage = max(1, min(100, $filter->perPage));

        if ($filter->forceEmpty) {
            return new PermitListPage([], 0, $page, $perPage);
        }

        $countQb = $this->createFilteredQueryBuilder($filter)
            ->select('COUNT(p.id)');
        $total = (int) $countQb->getQuery()->getSingleScalarResult();

        if ($total === 0) {
            return new PermitListPage([], 0, $page, $perPage);
        }

        /** @var list<PermitEntity> $items */
        $items = $this->createFilteredQueryBuilder($filter)
            ->orderBy('p.createdAt', 'DESC')
            ->addOrderBy('p.id', 'DESC')
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage)
            ->getQuery()
            ->getResult();

        return new PermitListPage($items, $total, $page, $perPage);
    }

    public function save(PermitEntity $permit): void
    {
        $em = $this->getEntityManager();
        $em->persist($permit);
        $em->flush();
    }

    public function remove(PermitEntity $permit): void
    {
        $em = $this->getEntityManager();
        $em->remove($permit);
        $em->flush();
    }

    private function createFilteredQueryBuilder(PermitListFilter $filter): QueryBuilder
    {
        $qb = $this->createQueryBuilder('p');

        if ($filter->lifecycleState !== null) {
            $qb->andWhere('p.lifecycleState = :lifecycleState')
                ->setParameter('lifecycleState', $filter->lifecycleState->value);
        }

        if ($filter->paymentStatus !== null) {
            $qb->andWhere('p.paymentStatus = :paymentStatus')
                ->setParameter('paymentStatus', $filter->paymentStatus->value);
        }

        if ($filter->vehicleType !== null) {
            $qb->andWhere('p.vehicleType = :vehicleType')
                ->setParameter('vehicleType', $filter->vehicleType->value);
        }

        if ($filter->isSuspended !== null) {
            $qb->andWhere('p.isSuspended = :isSuspended')
                ->setParameter('isSuspended', $filter->isSuspended);
        }

        if ($filter->isAnonymized !== null) {
            $qb->andWhere('p.isAnonymized = :isAnonymized')
                ->setParameter('isAnonymized', $filter->isAnonymized);
        }

        if ($filter->validityWindow !== null && $filter->referenceDate !== null) {
            $berlinTz = AppTimezone::default();
            $todayDate = new \DateTimeImmutable(
                $filter->referenceDate->setTimezone($berlinTz)->format('Y-m-d').' 00:00:00',
                $berlinTz,
            );

            if ($filter->validityWindow === 'current') {
                $qb->andWhere('p.validFrom <= :refDate')
                    ->andWhere('p.validUntil >= :refDate')
                    ->setParameter('refDate', $todayDate, Types::DATE_IMMUTABLE);
            } elseif ($filter->validityWindow === 'future') {
                $qb->andWhere('p.validFrom > :refDate')
                    ->setParameter('refDate', $todayDate, Types::DATE_IMMUTABLE);
            } elseif ($filter->validityWindow === 'expired') {
                $qb->andWhere('p.validUntil < :refDate')
                    ->setParameter('refDate', $todayDate, Types::DATE_IMMUTABLE);
            }
        }

        if ($filter->matchAnySearch) {
            $orX = $qb->expr()->orX();
            $hasAnySearch = false;

            if ($filter->plotNumber !== null && trim($filter->plotNumber) !== '') {
                $orX->add('p.plotNumber = :plotNumber');
                $qb->setParameter('plotNumber', trim($filter->plotNumber));
                $hasAnySearch = true;
            }

            if ($filter->code !== null && trim($filter->code) !== '') {
                $orX->add('p.code = :code');
                $qb->setParameter('code', strtoupper(trim($filter->code)));
                $hasAnySearch = true;
            }

            if ($filter->licensePlateBlindIndexes !== []) {
                $orX->add('p.licensePlateBlindIndex IN (:plateBlindIndexes)');
                $qb->setParameter('plateBlindIndexes', $filter->licensePlateBlindIndexes);
                $hasAnySearch = true;
            }

            if ($filter->emailBlindIndexes !== []) {
                $orX->add('p.emailBlindIndex IN (:emailBlindIndexes)');
                $qb->setParameter('emailBlindIndexes', $filter->emailBlindIndexes);
                $hasAnySearch = true;
            }

            if ($hasAnySearch) {
                $qb->andWhere($orX);
            }
        } else {
            if ($filter->plotNumber !== null && trim($filter->plotNumber) !== '') {
                $qb->andWhere('p.plotNumber = :plotNumber')
                    ->setParameter('plotNumber', trim($filter->plotNumber));
            }

            if ($filter->code !== null && trim($filter->code) !== '') {
                $qb->andWhere('p.code = :code')
                    ->setParameter('code', strtoupper(trim($filter->code)));
            }

            if ($filter->licensePlateBlindIndexes !== []) {
                $qb->andWhere('p.licensePlateBlindIndex IN (:plateBlindIndexes)')
                    ->setParameter('plateBlindIndexes', $filter->licensePlateBlindIndexes);
            }

            if ($filter->emailBlindIndexes !== []) {
                $qb->andWhere('p.emailBlindIndex IN (:emailBlindIndexes)')
                    ->setParameter('emailBlindIndexes', $filter->emailBlindIndexes);
            }
        }

        return $qb;
    }
}
