<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Finance;

use App\Contracts\Finance\FinanceListFilterDto;
use App\Contracts\Finance\FinanceListPageDto;
use App\Contracts\Finance\FinanceOperationException;
use App\Contracts\Finance\FinancePermitPortInterface;
use App\Contracts\Finance\FinancePermitRecordDto;
use App\Contracts\Finance\FinanceRevenueRowDto;
use App\Permit\Application\PermitLookupService;
use App\Permit\Domain\PermitDomainException;
use App\Permit\Domain\PermitFinancialCalculator;
use App\Permit\Domain\PermitLifecyclePolicy;
use App\Permit\Domain\PermitPaymentStatus;
use App\Permit\Domain\PermitTemplateCatalog;
use App\Permit\Domain\VehicleType;
use App\Permit\Infrastructure\Persistence\Entity\PermitEntity;
use App\Permit\Infrastructure\Persistence\Repository\PermitRepository;
use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Domain\PermitCode;
use App\SharedKernel\Domain\Time\AppTimezone;

final readonly class PermitFinanceAdapter implements FinancePermitPortInterface
{
    public function __construct(
        private PermitRepository $permitRepository,
        private PermitFinancialCalculator $financialCalculator,
        private PermitLifecyclePolicy $lifecyclePolicy,
        private PermitTemplateCatalog $templateCatalog,
        private ClockInterface $clock,
    ) {
    }

    public function findListPage(FinanceListFilterDto $filter): FinanceListPageDto
    {
        $now = $this->clock->now();
        $utcTz = new \DateTimeZone('UTC');
        $berlinTz = AppTimezone::default();

        $candidates = $this->permitRepository->findFinanceCandidateMetadata($filter->status, $filter->year);
        $matchedIds = [];

        foreach ($candidates as $row) {
            $createdAtUtc = $this->parseUtcDatetime($row['created_at'], $utcTz);
            $paidAtUtc = $row['paid_at'] !== null ? $this->parseUtcDatetime($row['paid_at'], $utcTz) : null;
            $validFromLocal = $this->parseBerlinDate($row['valid_from'], $berlinTz);

            if ($filter->status === FinanceListFilterDto::STATUS_OVERDUE) {
                $dueDate = $this->financialCalculator->calculateDueDate($createdAtUtc, $validFromLocal);
                $overdueLevel = $this->financialCalculator->overdueLevel(PermitPaymentStatus::UNPAID, $dueDate, $now);
                if ($overdueLevel < 1) {
                    continue;
                }
            }

            if ($filter->year !== null) {
                if ($filter->status === FinanceListFilterDto::STATUS_PAID) {
                    if ($paidAtUtc === null || (int) $paidAtUtc->setTimezone($berlinTz)->format('Y') !== $filter->year) {
                        continue;
                    }
                } elseif ($filter->status === FinanceListFilterDto::STATUS_WAIVED) {
                    if ((int) $createdAtUtc->setTimezone($berlinTz)->format('Y') !== $filter->year) {
                        continue;
                    }
                } elseif ($filter->status === FinanceListFilterDto::STATUS_ALL) {
                    $effective = $paidAtUtc ?? $createdAtUtc;
                    if ((int) $effective->setTimezone($berlinTz)->format('Y') !== $filter->year) {
                        continue;
                    }
                }
            }

            $matchedIds[] = $row['id'];
        }

        $total = count($matchedIds);
        $totalPages = max(1, (int) ceil($total / $filter->perPage));
        $currentPage = min($filter->page, $totalPages);
        $offset = ($currentPage - 1) * $filter->perPage;
        $pageIds = array_slice($matchedIds, $offset, $filter->perPage);

        $entities = $this->permitRepository->findByIdsPreservingOrder($pageIds);
        $items = array_map(
            fn (PermitEntity $entity): FinancePermitRecordDto => $this->toRecordDto($entity, $now),
            $entities,
        );

        return new FinanceListPageDto(
            items: $items,
            total: $total,
            page: $currentPage,
            perPage: $filter->perPage,
            totalPages: $totalPages,
        );
    }

    /**
     * @return list<FinanceRevenueRowDto>
     */
    public function findRevenueRowsForYears(?int $selectedYear): array
    {
        $utcTz = new \DateTimeZone('UTC');
        $rows = $this->permitRepository->findFinanceRevenueScalarRows($selectedYear);
        $dtos = [];

        foreach ($rows as $row) {
            $templateKey = $row['template_key'];
            $vehicleType = $row['vehicle_type'];

            $dtos[] = new FinanceRevenueRowDto(
                paidAt: $this->parseUtcDatetime($row['paid_at'], $utcTz),
                createdAt: $this->parseUtcDatetime($row['created_at'], $utcTz),
                priceCents: $row['price_cents'],
                discountCents: $row['discount_cents'],
                paymentStatus: $row['payment_status'],
                lifecycleState: $row['lifecycle_state'],
                templateKey: $templateKey,
                templateLabel: $this->resolveTemplateLabel($templateKey),
                vehicleType: $vehicleType,
                vehicleTypeLabel: $this->resolveVehicleTypeLabel($vehicleType),
            );
        }

        return $dtos;
    }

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
    public function findOpenReceivablesSummary(): array
    {
        $now = $this->clock->now();
        $utcTz = new \DateTimeZone('UTC');
        $berlinTz = AppTimezone::default();
        $rows = $this->permitRepository->findOpenReceivablesScalarRows();

        $unpaidCount = 0;
        $unpaidCents = 0;
        $overdueLevel1Count = 0;
        $overdueLevel1Cents = 0;
        $overdueLevel2Count = 0;
        $overdueLevel2Cents = 0;

        foreach ($rows as $row) {
            $cents = max(0, $row['price_cents']);
            ++$unpaidCount;
            $unpaidCents += $cents;

            $createdAtUtc = $this->parseUtcDatetime($row['created_at'], $utcTz);
            $validFromLocal = $this->parseBerlinDate($row['valid_from'], $berlinTz);
            $dueDate = $this->financialCalculator->calculateDueDate($createdAtUtc, $validFromLocal);
            $level = $this->financialCalculator->overdueLevel(PermitPaymentStatus::UNPAID, $dueDate, $now);

            if ($level === 1) {
                ++$overdueLevel1Count;
                $overdueLevel1Cents += $cents;
            } elseif ($level >= 2) {
                ++$overdueLevel2Count;
                $overdueLevel2Cents += $cents;
            }
        }

        return [
            'unpaidCount' => $unpaidCount,
            'unpaidCents' => $unpaidCents,
            'overdueLevel1Count' => $overdueLevel1Count,
            'overdueLevel1Cents' => $overdueLevel1Cents,
            'overdueLevel2Count' => $overdueLevel2Count,
            'overdueLevel2Cents' => $overdueLevel2Cents,
        ];
    }

    public function findByIdForFinance(string $permitId): ?FinancePermitRecordDto
    {
        $permit = $this->permitRepository->find($permitId);
        if (!$permit instanceof PermitEntity) {
            return null;
        }

        return $this->toRecordDto($permit, $this->clock->now());
    }

    /**
     * @return list<FinancePermitRecordDto>
     */
    public function findDueForReminder(int $limit = 100): array
    {
        $now = $this->clock->now();
        $cappedLimit = max(1, $limit);
        $entities = $this->permitRepository->findDueReminderCandidateEntities();
        $due = [];

        foreach ($entities as $entity) {
            $dto = $this->toRecordDto($entity, $now);
            if ($dto->overdueLevel < 1 || !$dto->canSendReminder) {
                continue;
            }
            if ($dto->applicantEmail === null || trim($dto->applicantEmail) === '') {
                continue;
            }

            $due[] = $dto;
            if (count($due) >= $cappedLimit) {
                break;
            }
        }

        return $due;
    }

    /**
     * @return list<FinancePermitRecordDto>
     */
    public function findForCsvExport(int $year, string $scope): array
    {
        $now = $this->clock->now();
        $berlinTz = AppTimezone::default();
        $entities = $this->permitRepository->findForFinanceCsvExport($year, $scope);
        $records = [];

        foreach ($entities as $entity) {
            if ($scope === 'paid') {
                $paidAt = $entity->getPaidAt() !== null ? $this->asUtc($entity->getPaidAt()) : null;
                if ($paidAt === null || (int) $paidAt->setTimezone($berlinTz)->format('Y') !== $year) {
                    continue;
                }
            } elseif ($scope === 'all') {
                $effective = $entity->getPaidAt() !== null
                    ? $this->asUtc($entity->getPaidAt())
                    : $this->asUtc($entity->getCreatedAt());
                if ((int) $effective->setTimezone($berlinTz)->format('Y') !== $year) {
                    continue;
                }
            }

            $records[] = $this->toRecordDto($entity, $now);
        }

        return $records;
    }

    public function markAsPaid(string $permitId, \DateTimeImmutable $paidAtUtc): FinancePermitRecordDto
    {
        $permit = $this->permitRepository->find($permitId);
        if (!$permit instanceof PermitEntity) {
            throw new FinanceOperationException('Genehmigung wurde nicht gefunden.');
        }

        try {
            $this->lifecyclePolicy->assertCanMarkPaid(
                $permit->getLifecycleState(),
                $permit->getPaymentStatus(),
                $permit->isAnonymized(),
            );
        } catch (PermitDomainException $e) {
            throw new FinanceOperationException($e->getMessage(), 0, $e);
        }

        $permit->markPaid($paidAtUtc);
        $this->permitRepository->save($permit);

        return $this->toRecordDto($permit, $this->clock->now());
    }

    public function recordReminderSent(string $permitId, \DateTimeImmutable $sentAtUtc): FinancePermitRecordDto
    {
        $permit = $this->permitRepository->find($permitId);
        if (!$permit instanceof PermitEntity) {
            throw new FinanceOperationException('Genehmigung wurde nicht gefunden.');
        }

        $permit->recordReminderSent($sentAtUtc);
        $this->permitRepository->save($permit);

        return $this->toRecordDto($permit, $this->clock->now());
    }

    private function toRecordDto(PermitEntity $permit, \DateTimeImmutable $now): FinancePermitRecordDto
    {
        $paymentStatus = $permit->getPaymentStatus();
        $createdAtUtc = $this->asUtc($permit->getCreatedAt());
        $paidAtUtc = $permit->getPaidAt() !== null ? $this->asUtc($permit->getPaidAt()) : null;
        $lastReminderAtUtc = $permit->getLastReminderAt() !== null ? $this->asUtc($permit->getLastReminderAt()) : null;
        $validFromBerlin = $this->asBerlinDate($permit->getValidFrom());
        $validUntilBerlin = $this->asBerlinDate($permit->getValidUntil());

        $dueDate = $this->financialCalculator->calculateDueDate($createdAtUtc, $validFromBerlin);
        $overdueLevel = $this->financialCalculator->overdueLevel($paymentStatus, $dueDate, $now);
        $canSendReminder = !$permit->isAnonymized()
            && !$permit->isSuspended()
            && $permit->getLifecycleState()->isActive()
            && $this->financialCalculator->canSendReminder($paymentStatus, $lastReminderAtUtc, $now);

        $sepaReference = $this->financialCalculator->formatWireTransferReference(
            PermitCode::fromString($permit->getCode()),
            $permit->isAnonymized() ? '' : ($permit->getLastName() ?? ''),
            $permit->isAnonymized() ? '' : ($permit->getFirstName() ?? ''),
        );

        $plotNumberDisplay = $permit->isAnonymized()
            ? 'Anonymisiert'
            : ($permit->getPlotNumber() ?? '-');
        $licensePlateDisplay = $permit->isAnonymized()
            ? 'Anonymisiert'
            : ($permit->getLicensePlate() ?? PermitLookupService::FLEXIBLE_VEHICLE_LABEL);

        return new FinancePermitRecordDto(
            id: $permit->getId(),
            code: $permit->getCode(),
            templateKey: $permit->getTemplateKey(),
            templateLabel: $this->resolveTemplateLabel($permit->getTemplateKey()),
            vehicleType: $permit->getVehicleType()->value,
            vehicleTypeLabel: $permit->getVehicleType()->label(),
            lifecycleState: $permit->getLifecycleState()->value,
            paymentStatus: $paymentStatus->value,
            priceCents: $permit->getPriceCents(),
            discountCents: $permit->getDiscountCents(),
            voucherCode: $permit->getVoucherCode(),
            validFrom: $validFromBerlin,
            validUntil: $validUntilBerlin,
            createdAt: $createdAtUtc,
            paidAt: $paidAtUtc,
            lastReminderAt: $lastReminderAtUtc,
            dueDate: $dueDate,
            overdueLevel: $overdueLevel,
            canSendReminder: $canSendReminder,
            sepaReference: $sepaReference,
            isAnonymized: $permit->isAnonymized(),
            plotNumberDisplay: $plotNumberDisplay,
            licensePlateDisplay: $licensePlateDisplay,
            applicantName: $permit->isAnonymized() ? null : $permit->getFullName(),
            applicantEmail: $permit->isAnonymized() ? null : $permit->getEmail(),
            isSuspended: $permit->isSuspended(),
        );
    }

    private function asUtc(\DateTimeImmutable $dateTime): \DateTimeImmutable
    {
        return new \DateTimeImmutable($dateTime->format('Y-m-d H:i:s'), new \DateTimeZone('UTC'));
    }

    private function asBerlinDate(\DateTimeImmutable $date): \DateTimeImmutable
    {
        return new \DateTimeImmutable($date->format('Y-m-d').' 00:00:00', AppTimezone::default());
    }

    private function resolveTemplateLabel(string $templateKey): string
    {
        return $this->templateCatalog->has($templateKey)
            ? $this->templateCatalog->get($templateKey)->label
            : $templateKey;
    }

    private function resolveVehicleTypeLabel(string $vehicleType): string
    {
        $resolved = VehicleType::tryFrom($vehicleType);

        return $resolved !== null ? $resolved->label() : $vehicleType;
    }

    private function parseUtcDatetime(string $raw, \DateTimeZone $utcTz): \DateTimeImmutable
    {
        return new \DateTimeImmutable($raw, $utcTz);
    }

    private function parseBerlinDate(string $raw, \DateTimeZone $berlinTz): \DateTimeImmutable
    {
        return new \DateTimeImmutable(substr($raw, 0, 10).' 00:00:00', $berlinTz);
    }
}
