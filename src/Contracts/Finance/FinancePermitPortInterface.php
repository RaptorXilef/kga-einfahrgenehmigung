<?php

declare(strict_types=1);

namespace App\Contracts\Finance;

interface FinancePermitPortInterface
{
    public function findListPage(FinanceListFilterDto $filter): FinanceListPageDto;

    /**
     * @return list<FinanceRevenueRowDto>
     */
    public function findRevenueRowsForYears(?int $selectedYear): array;

    /**
     * @return array{
     *     unpaidCount: int,
     *     unpaidCents: int,
     *     overdueLevel1Count: int,
     *     overdueLevel1Cents: int,
     *     overdueLevel2Count: int,
     *     overdueLevel2Cents: int
     * }
     */
    public function findOpenReceivablesSummary(): array;

    public function findByIdForFinance(string $permitId): ?FinancePermitRecordDto;

    /**
     * @return list<FinancePermitRecordDto>
     */
    public function findDueForReminder(int $limit = 100): array;

    /**
     * @return list<FinancePermitRecordDto>
     */
    public function findForCsvExport(int $year, string $scope): array;

    /**
     * @throws FinanceOperationException
     */
    public function markAsPaid(string $permitId, \DateTimeImmutable $paidAtUtc): FinancePermitRecordDto;

    /**
     * @throws FinanceOperationException
     */
    public function recordReminderSent(string $permitId, \DateTimeImmutable $sentAtUtc): FinancePermitRecordDto;
}
