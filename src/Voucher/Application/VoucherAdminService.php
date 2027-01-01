<?php

declare(strict_types=1);

namespace App\Voucher\Application;

use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Contracts\Audit\CurrentAuditActorProviderInterface;
use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Domain\VoucherCode;
use App\Voucher\Domain\VoucherCodeGenerator;
use App\Voucher\Domain\VoucherDiscountCalculator;
use App\Voucher\Domain\VoucherDiscountType;
use App\Voucher\Domain\VoucherDomainException;
use App\Voucher\Infrastructure\Persistence\Entity\VoucherEntity;
use App\Voucher\Infrastructure\Persistence\Repository\VoucherRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final readonly class VoucherAdminService
{
    public function __construct(
        private VoucherRepository $voucherRepository,
        private EntityManagerInterface $entityManager,
        private VoucherDiscountCalculator $calculator,
        private VoucherCodeGenerator $codeGenerator,
        private ClockInterface $clock,
        private AuditLoggerInterface $auditLogger,
        private CurrentAuditActorProviderInterface $actorProvider,
    ) {
    }

    public function createSingle(
        ?string $rawCode,
        ?string $prefix,
        VoucherDiscountType $discountType,
        int $discountValue,
        ?int $maxUses,
        ?\DateTimeImmutable $validFrom,
        ?\DateTimeImmutable $validUntil,
        ?string $allowedTemplateKey,
        bool $isActive,
        ?string $note,
        ?string $ipAddress = null,
    ): VoucherEntity {
        $this->calculator->validateConfiguration(
            discountType: $discountType,
            discountValue: $discountValue,
            maxUses: $maxUses,
            usedCount: 0,
            validFrom: $validFrom,
            validUntil: $validUntil,
        );

        $code = $this->resolveSingleCode($rawCode, $prefix);
        if ($this->voucherRepository->existsByCode($code)) {
            throw new VoucherDomainException(sprintf('Der Gutscheincode "%s" existiert bereits.', $code->value()));
        }

        $now = $this->clock->now();
        $actor = $this->actorProvider->currentActor();

        $voucher = new VoucherEntity(
            id: Uuid::v4()->toRfc4122(),
            code: $code,
            discountType: $discountType,
            discountValue: $discountValue,
            maxUses: $maxUses,
            validFrom: $validFrom,
            validUntil: $validUntil,
            allowedTemplateKey: $allowedTemplateKey,
            isActive: $isActive,
            note: $note,
            createdByUserId: $actor->userId,
            now: $now,
        );

        $this->voucherRepository->save($voucher);

        $this->auditLogger->log(new AuditEntry(
            action: 'voucher.created',
            actor: $actor,
            targetType: 'voucher',
            targetId: $voucher->getId(),
            context: [
                'code' => $voucher->getCode(),
                'discount_type' => $voucher->getDiscountType()->value,
                'discount_value' => $voucher->getDiscountValue(),
                'max_uses' => $voucher->getMaxUses(),
                'allowed_template_key' => $voucher->getAllowedTemplateKey(),
                'is_active' => $voucher->isActive(),
            ],
            ipAddress: $ipAddress,
        ));

        return $voucher;
    }

    /**
     * @return list<VoucherEntity>
     */
    public function createBatch(
        int $count,
        ?string $prefix,
        VoucherDiscountType $discountType,
        int $discountValue,
        ?int $maxUses,
        ?\DateTimeImmutable $validFrom,
        ?\DateTimeImmutable $validUntil,
        ?string $allowedTemplateKey,
        bool $isActive,
        ?string $note,
        ?string $ipAddress = null,
    ): array {
        $this->calculator->validateConfiguration(
            discountType: $discountType,
            discountValue: $discountValue,
            maxUses: $maxUses,
            usedCount: 0,
            validFrom: $validFrom,
            validUntil: $validUntil,
        );

        $codes = $this->generateUniqueBatchCodes($count, $prefix);
        $now = $this->clock->now();
        $actor = $this->actorProvider->currentActor();

        $created = [];
        $this->entityManager->wrapInTransaction(function () use (
            $codes,
            $discountType,
            $discountValue,
            $maxUses,
            $validFrom,
            $validUntil,
            $allowedTemplateKey,
            $isActive,
            $note,
            $actor,
            $now,
            &$created,
        ): void {
            foreach ($codes as $code) {
                $voucher = new VoucherEntity(
                    id: Uuid::v4()->toRfc4122(),
                    code: $code,
                    discountType: $discountType,
                    discountValue: $discountValue,
                    maxUses: $maxUses,
                    validFrom: $validFrom,
                    validUntil: $validUntil,
                    allowedTemplateKey: $allowedTemplateKey,
                    isActive: $isActive,
                    note: $note,
                    createdByUserId: $actor->userId,
                    now: $now,
                );
                $this->entityManager->persist($voucher);
                $created[] = $voucher;
            }
            $this->entityManager->flush();
        });

        $this->auditLogger->log(new AuditEntry(
            action: 'voucher.batch_created',
            actor: $actor,
            targetType: 'voucher',
            targetId: 'batch',
            context: [
                'count' => count($created),
                'prefix' => $prefix !== null && trim($prefix) !== '' ? strtoupper(trim($prefix)) : 'V',
                'discount_type' => $discountType->value,
                'discount_value' => $discountValue,
                'max_uses' => $maxUses,
                'allowed_template_key' => $allowedTemplateKey,
                'is_active' => $isActive,
            ],
            ipAddress: $ipAddress,
        ));

        return $created;
    }

    public function update(
        VoucherEntity $voucher,
        bool $isActive,
        ?int $maxUses,
        ?\DateTimeImmutable $validFrom,
        ?\DateTimeImmutable $validUntil,
        ?string $allowedTemplateKey,
        ?string $note,
        ?string $ipAddress = null,
    ): void {
        $this->calculator->validateConfiguration(
            discountType: $voucher->getDiscountType(),
            discountValue: $voucher->getDiscountValue(),
            maxUses: $maxUses,
            usedCount: $voucher->getUsedCount(),
            validFrom: $validFrom,
            validUntil: $validUntil,
        );

        $voucher->updateSettings(
            isActive: $isActive,
            maxUses: $maxUses,
            validFrom: $validFrom,
            validUntil: $validUntil,
            allowedTemplateKey: $allowedTemplateKey,
            note: $note,
            now: $this->clock->now(),
        );

        $this->entityManager->flush();

        $this->auditLogger->log(new AuditEntry(
            action: 'voucher.updated',
            actor: $this->actorProvider->currentActor(),
            targetType: 'voucher',
            targetId: $voucher->getId(),
            context: [
                'code' => $voucher->getCode(),
                'max_uses' => $voucher->getMaxUses(),
                'allowed_template_key' => $voucher->getAllowedTemplateKey(),
                'is_active' => $voucher->isActive(),
            ],
            ipAddress: $ipAddress,
        ));
    }

    public function toggleActive(VoucherEntity $voucher, ?string $ipAddress = null): bool
    {
        $newState = !$voucher->isActive();
        $voucher->setActive($newState, $this->clock->now());
        $this->entityManager->flush();

        $this->auditLogger->log(new AuditEntry(
            action: 'voucher.toggled',
            actor: $this->actorProvider->currentActor(),
            targetType: 'voucher',
            targetId: $voucher->getId(),
            context: [
                'code' => $voucher->getCode(),
                'is_active' => $newState,
            ],
            ipAddress: $ipAddress,
        ));

        return $newState;
    }

    public function delete(VoucherEntity $voucher, ?string $ipAddress = null): void
    {
        $voucherId = $voucher->getId();
        $code = $voucher->getCode();
        $usedCount = $voucher->getUsedCount();

        $this->voucherRepository->remove($voucher);

        $this->auditLogger->log(new AuditEntry(
            action: 'voucher.deleted',
            actor: $this->actorProvider->currentActor(),
            targetType: 'voucher',
            targetId: $voucherId,
            context: [
                'code' => $code,
                'used_count' => $usedCount,
            ],
            ipAddress: $ipAddress,
        ));
    }

    private function resolveSingleCode(?string $rawCode, ?string $prefix): VoucherCode
    {
        if ($rawCode !== null && trim($rawCode) !== '') {
            try {
                return VoucherCode::fromString($rawCode);
            } catch (\InvalidArgumentException $e) {
                throw new VoucherDomainException('Der Gutscheincode muss 3 bis 50 Zeichen lang sein und darf nur Buchstaben, Ziffern, Bindestriche und Unterstriche enthalten.', 0, $e);
            }
        }

        for ($attempt = 0; $attempt < 20; ++$attempt) {
            $candidate = $this->codeGenerator->generate($prefix);
            if (!$this->voucherRepository->existsByCode($candidate)) {
                return $candidate;
            }
        }

        throw new VoucherDomainException('Es konnte kein eindeutiger Gutscheincode erzeugt werden.');
    }

    /**
     * @return list<VoucherCode>
     */
    private function generateUniqueBatchCodes(int $count, ?string $prefix): array
    {
        $existing = [];
        for ($attempt = 0; $attempt < 5; ++$attempt) {
            $candidates = $this->codeGenerator->generateBatch($count, $prefix, $existing);
            $values = array_map(static fn (VoucherCode $c): string => $c->value(), $candidates);
            $conflicts = $this->voucherRepository->findExistingCodes($values);
            if ($conflicts === []) {
                return $candidates;
            }
            $existing = array_values(array_unique(array_merge($existing, $conflicts)));
        }

        throw new VoucherDomainException('Es konnten nicht genuegend eindeutige Gutscheincodes fuer die Stapel-Erstellung erzeugt werden.');
    }
}
