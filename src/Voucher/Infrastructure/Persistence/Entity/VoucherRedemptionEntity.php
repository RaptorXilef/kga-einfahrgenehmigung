<?php

declare(strict_types=1);

namespace App\Voucher\Infrastructure\Persistence\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'voucher_redemptions')]
#[ORM\UniqueConstraint(name: 'uniq_vr_permit_id', columns: ['permit_id'])]
#[ORM\Index(name: 'idx_vr_voucher_id', columns: ['voucher_id'])]
#[ORM\Index(name: 'idx_vr_redeemed_at', columns: ['redeemed_at'])]
class VoucherRedemptionEntity
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', type: Types::STRING, length: 36)]
    private string $id;

    #[ORM\ManyToOne(targetEntity: VoucherEntity::class)]
    #[ORM\JoinColumn(name: 'voucher_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private VoucherEntity $voucher;

    #[ORM\Column(name: 'permit_id', type: Types::STRING, length: 36)]
    private string $permitId;

    #[ORM\Column(name: 'discount_cents', type: Types::INTEGER, options: ['default' => 0])]
    private int $discountCents;

    #[ORM\Column(name: 'redeemed_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $redeemedAt;

    public function __construct(
        string $id,
        VoucherEntity $voucher,
        string $permitId,
        int $discountCents,
        \DateTimeImmutable $redeemedAt,
    ) {
        $this->id = $id;
        $this->voucher = $voucher;
        $this->permitId = $permitId;
        $this->discountCents = $discountCents;
        $this->redeemedAt = $redeemedAt->setTimezone(new \DateTimeZone('UTC'));
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getVoucher(): VoucherEntity
    {
        return $this->voucher;
    }

    public function getPermitId(): string
    {
        return $this->permitId;
    }

    public function getDiscountCents(): int
    {
        return $this->discountCents;
    }

    public function getRedeemedAt(): \DateTimeImmutable
    {
        return $this->redeemedAt;
    }
}
