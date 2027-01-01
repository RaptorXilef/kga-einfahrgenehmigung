<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Persistence\Repository;

use App\Permit\Domain\PermitLifecycleState;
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

    public function findPaginated(PermitListFilter $filter): PermitListPage
    {
        $page = max(1, $filter->page);
        $perPage = max(1, min(100, $filter->perPage));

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

        return $qb;
    }
}
