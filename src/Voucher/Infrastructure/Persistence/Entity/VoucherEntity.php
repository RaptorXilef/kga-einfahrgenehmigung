<?php

declare(strict_types=1);

namespace App\Voucher\Infrastructure\Persistence\Entity;

use App\SharedKernel\Domain\Time\AppTimezone;
use App\SharedKernel\Domain\VoucherCode;
use App\Voucher\Domain\VoucherDiscountType;
use App\Voucher\Domain\VoucherRuleSnapshot;
use App\Voucher\Infrastructure\Persistence\Repository\VoucherRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: VoucherRepository::class)]
#[ORM\Table(name: 'vouchers')]
#[ORM\UniqueConstraint(name: 'uniq_vouchers_code', columns: ['code'])]
#[ORM\Index(name: 'idx_vouchers_is_active', columns: ['is_active'])]
#[ORM\Index(name: 'idx_vouchers_created_at', columns: ['created_at'])]
class VoucherEntity
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', type: Types::STRING, length: 36)]
    private string $id;

    #[ORM\Column(name: 'code', type: Types::STRING, length: 50)]
    private string $code;

    #[ORM\Column(name: 'discount_type', type: Types::STRING, length: 20)]
    private string $discountType;

    #[ORM\Column(name: 'discount_value', type: Types::INTEGER, options: ['default' => 0])]
    private int $discountValue;

    #[ORM\Column(name: 'max_uses', type: Types::INTEGER, nullable: true)]
    private ?int $maxUses;

    #[ORM\Column(name: 'used_count', type: Types::INTEGER, options: ['default' => 0])]
    private int $usedCount;

    #[ORM\Column(name: 'valid_from', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $validFrom;

    #[ORM\Column(name: 'valid_until', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $validUntil;

    #[ORM\Column(name: 'allowed_template_key', type: Types::STRING, length: 40, nullable: true)]
    private ?string $allowedTemplateKey;

    #[ORM\Column(name: 'is_active', type: Types::BOOLEAN, options: ['default' => true])]
    private bool $isActive;

    #[ORM\Column(name: 'note', type: Types::TEXT, nullable: true)]
    private ?string $note;

    #[ORM\Column(name: 'created_by_user_id', type: Types::STRING, length: 36, nullable: true)]
    private ?string $createdByUserId;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        string $id,
        VoucherCode $code,
        VoucherDiscountType $discountType,
        int $discountValue,
        ?int $maxUses,
        ?\DateTimeImmutable $validFrom,
        ?\DateTimeImmutable $validUntil,
        ?string $allowedTemplateKey,
        bool $isActive,
        ?string $note,
        ?string $createdByUserId,
        \DateTimeImmutable $now,
        int $usedCount = 0,
    ) {
        $utcNow = $now->setTimezone(new \DateTimeZone('UTC'));
        $berlinTz = AppTimezone::default();

        $this->id = $id;
        $this->code = $code->value();
        $this->discountType = $discountType->value;
        $this->discountValue = $discountValue;
        $this->maxUses = $maxUses;
        $this->usedCount = $usedCount;
        $this->validFrom = $validFrom !== null
            ? new \DateTimeImmutable($validFrom->setTimezone($berlinTz)->format('Y-m-d').' 00:00:00', $berlinTz)
            : null;
        $this->validUntil = $validUntil !== null
            ? new \DateTimeImmutable($validUntil->setTimezone($berlinTz)->format('Y-m-d').' 00:00:00', $berlinTz)
            : null;
        $this->allowedTemplateKey = $allowedTemplateKey !== null && trim($allowedTemplateKey) !== ''
            ? trim($allowedTemplateKey)
            : null;
        $this->isActive = $isActive;
        $this->note = $note !== null && trim($note) !== '' ? trim($note) : null;
        $this->createdByUserId = $createdByUserId;
        $this->createdAt = $utcNow;
        $this->updatedAt = $utcNow;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getDiscountType(): VoucherDiscountType
    {
        return VoucherDiscountType::from($this->discountType);
    }

    public function getDiscountValue(): int
    {
        return $this->discountValue;
    }

    public function getMaxUses(): ?int
    {
        return $this->maxUses;
    }

    public function getUsedCount(): int
    {
        return $this->usedCount;
    }

    public function getValidFrom(): ?\DateTimeImmutable
    {
        return $this->validFrom;
    }

    public function getValidUntil(): ?\DateTimeImmutable
    {
        return $this->validUntil;
    }

    public function getAllowedTemplateKey(): ?string
    {
        return $this->allowedTemplateKey;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function getCreatedByUserId(): ?string
    {
        return $this->createdByUserId;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function toRuleSnapshot(): VoucherRuleSnapshot
    {
        return new VoucherRuleSnapshot(
            voucherId: $this->id,
            code: VoucherCode::fromString($this->code),
            discountType: $this->getDiscountType(),
            discountValue: $this->discountValue,
            maxUses: $this->maxUses,
            usedCount: $this->usedCount,
            validFrom: $this->validFrom,
            validUntil: $this->validUntil,
            allowedTemplateKey: $this->allowedTemplateKey,
            isActive: $this->isActive,
        );
    }

    public function updateSettings(
        bool $isActive,
        ?int $maxUses,
        ?\DateTimeImmutable $validFrom,
        ?\DateTimeImmutable $validUntil,
        ?string $allowedTemplateKey,
        ?string $note,
        \DateTimeImmutable $now,
    ): void {
        $berlinTz = AppTimezone::default();

        $this->isActive = $isActive;
        $this->maxUses = $maxUses;
        $this->validFrom = $validFrom !== null
            ? new \DateTimeImmutable($validFrom->setTimezone($berlinTz)->format('Y-m-d').' 00:00:00', $berlinTz)
            : null;
        $this->validUntil = $validUntil !== null
            ? new \DateTimeImmutable($validUntil->setTimezone($berlinTz)->format('Y-m-d').' 00:00:00', $berlinTz)
            : null;
        $this->allowedTemplateKey = $allowedTemplateKey !== null && trim($allowedTemplateKey) !== ''
            ? trim($allowedTemplateKey)
            : null;
        $this->note = $note !== null && trim($note) !== '' ? trim($note) : null;
        $this->updatedAt = $now->setTimezone(new \DateTimeZone('UTC'));
    }

    public function setActive(bool $isActive, \DateTimeImmutable $now): void
    {
        $this->isActive = $isActive;
        $this->updatedAt = $now->setTimezone(new \DateTimeZone('UTC'));
    }
}
