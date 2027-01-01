<?php

declare(strict_types=1);

namespace App\Voucher\Infrastructure\Persistence\Repository;

use App\SharedKernel\Domain\Time\AppTimezone;
use App\SharedKernel\Domain\VoucherCode;
use App\Voucher\Domain\VoucherDiscountType;
use App\Voucher\Domain\VoucherStatus;
use App\Voucher\Infrastructure\Persistence\Entity\VoucherEntity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<VoucherEntity>
 */
final class VoucherRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, VoucherEntity::class);
    }

    public function findById(string $id): ?VoucherEntity
    {
        /** @var VoucherEntity|null $voucher */
        $voucher = $this->find($id);

        return $voucher;
    }

    public function findByCode(VoucherCode $code): ?VoucherEntity
    {
        /** @var VoucherEntity|null $voucher */
        $voucher = $this->findOneBy(['code' => $code->value()]);

        return $voucher;
    }

    public function existsByCode(VoucherCode $code): bool
    {
        $count = (int) $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->where('v.code = :code')
            ->setParameter('code', $code->value())
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }

    /**
     * @param list<string> $codes
     *
     * @return list<string>
     */
    public function findExistingCodes(array $codes): array
    {
        if ($codes === []) {
            return [];
        }

        /** @var list<array{code: string}> $rows */
        $rows = $this->createQueryBuilder('v')
            ->select('v.code')
            ->where('v.code IN (:codes)')
            ->setParameter('codes', $codes)
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): string => $row['code'], $rows);
    }

    /**
     * @return array{items: list<VoucherEntity>, total: int}
     */
    public function findPaginated(
        ?string $statusFilter,
        ?string $discountTypeFilter,
        \DateTimeImmutable $todayBerlin,
        int $page,
        int $perPage,
    ): array {
        $todayDate = new \DateTimeImmutable(
            $todayBerlin->setTimezone(AppTimezone::default())->format('Y-m-d').' 00:00:00',
            AppTimezone::default(),
        );

        $countQb = $this->createQueryBuilder('v')->select('COUNT(v.id)');
        $this->applyFilters($countQb, $statusFilter, $discountTypeFilter, $todayDate);
        $total = (int) $countQb->getQuery()->getSingleScalarResult();

        if ($total === 0) {
            return ['items' => [], 'total' => 0];
        }

        $safePage = max(1, $page);
        $itemsQb = $this->createQueryBuilder('v')
            ->orderBy('v.createdAt', 'DESC')
            ->addOrderBy('v.code', 'ASC')
            ->setFirstResult(($safePage - 1) * $perPage)
            ->setMaxResults($perPage);
        $this->applyFilters($itemsQb, $statusFilter, $discountTypeFilter, $todayDate);

        /** @var list<VoucherEntity> $items */
        $items = $itemsQb->getQuery()->getResult();

        return [
            'items' => $items,
            'total' => $total,
        ];
    }

    public function save(VoucherEntity $entity): void
    {
        $em = $this->getEntityManager();
        $em->persist($entity);
        $em->flush();
    }

    public function remove(VoucherEntity $entity): void
    {
        $em = $this->getEntityManager();
        $em->remove($entity);
        $em->flush();
    }

    private function applyFilters(
        QueryBuilder $qb,
        ?string $statusFilter,
        ?string $discountTypeFilter,
        \DateTimeImmutable $todayDate,
    ): void {
        $status = $statusFilter !== null ? VoucherStatus::tryFrom($statusFilter) : null;
        if ($status !== null) {
            match ($status) {
                VoucherStatus::INACTIVE => $qb
                    ->andWhere('v.isActive = :isActive')
                    ->setParameter('isActive', false),
                VoucherStatus::EXHAUSTED => $qb
                    ->andWhere('v.isActive = :isActive')
                    ->andWhere('v.maxUses IS NOT NULL')
                    ->andWhere('v.usedCount >= v.maxUses')
                    ->setParameter('isActive', true),
                VoucherStatus::EXPIRED => $qb
                    ->andWhere('v.isActive = :isActive')
                    ->andWhere('(v.maxUses IS NULL OR v.usedCount < v.maxUses)')
                    ->andWhere('v.validUntil IS NOT NULL')
                    ->andWhere('v.validUntil < :today')
                    ->setParameter('isActive', true)
                    ->setParameter('today', $todayDate, Types::DATE_IMMUTABLE),
                VoucherStatus::SCHEDULED => $qb
                    ->andWhere('v.isActive = :isActive')
                    ->andWhere('(v.maxUses IS NULL OR v.usedCount < v.maxUses)')
                    ->andWhere('(v.validUntil IS NULL OR v.validUntil >= :today)')
                    ->andWhere('v.validFrom IS NOT NULL')
                    ->andWhere('v.validFrom > :today')
                    ->setParameter('isActive', true)
                    ->setParameter('today', $todayDate, Types::DATE_IMMUTABLE),
                VoucherStatus::ACTIVE => $qb
                    ->andWhere('v.isActive = :isActive')
                    ->andWhere('(v.maxUses IS NULL OR v.usedCount < v.maxUses)')
                    ->andWhere('(v.validUntil IS NULL OR v.validUntil >= :today)')
                    ->andWhere('(v.validFrom IS NULL OR v.validFrom <= :today)')
                    ->setParameter('isActive', true)
                    ->setParameter('today', $todayDate, Types::DATE_IMMUTABLE),
            };
        }

        $discountType = $discountTypeFilter !== null ? VoucherDiscountType::tryFrom($discountTypeFilter) : null;
        if ($discountType !== null) {
            $qb
                ->andWhere('v.discountType = :discountType')
                ->setParameter('discountType', $discountType->value);
        }
    }
}
