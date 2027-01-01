<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Persistence\Entity;

use App\Permit\Infrastructure\Persistence\Repository\PendingPermitVerificationRepository;
use App\SharedKernel\Domain\Attribute\EncryptedField;
use App\SharedKernel\Domain\Time\AppTimezone;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PendingPermitVerificationRepository::class)]
#[ORM\Table(name: 'pending_permit_verifications')]
#[ORM\UniqueConstraint(name: 'uniq_ppv_token_hash', columns: ['token_hash'])]
#[ORM\Index(name: 'idx_ppv_short_code_hash', columns: ['short_code_hash'])]
#[ORM\Index(name: 'idx_ppv_stage_expires', columns: ['stage', 'expires_at'])]
#[ORM\Index(name: 'idx_ppv_collision', columns: ['plot_number', 'valid_from', 'valid_until'])]
#[ORM\Index(name: 'idx_ppv_email_bi', columns: ['email_blind_index'])]
#[ORM\Index(name: 'idx_ppv_plate_bi', columns: ['license_plate_blind_index'])]
#[ORM\Index(name: 'idx_ppv_expires_at', columns: ['expires_at'])]
class PendingPermitVerificationEntity
{
    public const string STAGE_PENDING = 'pending';
    public const string STAGE_VERIFIED = 'verified';

    #[ORM\Id]
    #[ORM\Column(name: 'id', type: Types::STRING, length: 36)]
    private string $id;

    #[ORM\Column(name: 'token_hash', type: Types::STRING, length: 64)]
    private string $tokenHash;

    #[ORM\Column(name: 'short_code_hash', type: Types::STRING, length: 64)]
    private string $shortCodeHash;

    #[ORM\Column(name: 'stage', type: Types::STRING, length: 16)]
    private string $stage;

    #[ORM\Column(name: 'plot_number', type: Types::STRING, length: 20)]
    private string $plotNumber;

    #[ORM\Column(name: 'license_plate_blind_index', type: Types::STRING, length: 64, nullable: true)]
    private ?string $licensePlateBlindIndex;

    #[ORM\Column(name: 'email_blind_index', type: Types::STRING, length: 64)]
    private string $emailBlindIndex;

    #[ORM\Column(name: 'valid_from', type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $validFrom;

    #[ORM\Column(name: 'valid_until', type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $validUntil;

    #[EncryptedField]
    #[ORM\Column(name: 'payload_encrypted', type: Types::TEXT)]
    private string $payloadEncrypted;

    #[ORM\Column(name: 'expires_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $expiresAt;

    #[ORM\Column(name: 'verified_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $verifiedAt = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        string $id,
        string $tokenHash,
        string $shortCodeHash,
        string $plotNumber,
        ?string $licensePlateBlindIndex,
        string $emailBlindIndex,
        \DateTimeImmutable $validFrom,
        \DateTimeImmutable $validUntil,
        string $payloadJson,
        \DateTimeImmutable $expiresAt,
        \DateTimeImmutable $now,
        string $stage = self::STAGE_PENDING,
    ) {
        $utcTz = new \DateTimeZone('UTC');
        $berlinTz = AppTimezone::default();

        $this->id = $id;
        $this->tokenHash = $tokenHash;
        $this->shortCodeHash = $shortCodeHash;
        $this->stage = $stage;
        $this->plotNumber = $plotNumber;
        $this->licensePlateBlindIndex = $licensePlateBlindIndex;
        $this->emailBlindIndex = $emailBlindIndex;
        $this->validFrom = new \DateTimeImmutable($validFrom->setTimezone($berlinTz)->format('Y-m-d').' 00:00:00', $berlinTz);
        $this->validUntil = new \DateTimeImmutable($validUntil->setTimezone($berlinTz)->format('Y-m-d').' 00:00:00', $berlinTz);
        $this->payloadEncrypted = $payloadJson;
        $this->expiresAt = $expiresAt->setTimezone($utcTz);
        $this->createdAt = $now->setTimezone($utcTz);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getTokenHash(): string
    {
        return $this->tokenHash;
    }

    public function getShortCodeHash(): string
    {
        return $this->shortCodeHash;
    }

    public function getStage(): string
    {
        return $this->stage;
    }

    public function getPlotNumber(): string
    {
        return $this->plotNumber;
    }

    public function getLicensePlateBlindIndex(): ?string
    {
        return $this->licensePlateBlindIndex;
    }

    public function getEmailBlindIndex(): string
    {
        return $this->emailBlindIndex;
    }

    public function getValidFrom(): \DateTimeImmutable
    {
        return $this->validFrom;
    }

    public function getValidUntil(): \DateTimeImmutable
    {
        return $this->validUntil;
    }

    public function getPayloadJson(): string
    {
        return $this->payloadEncrypted;
    }

    public function getExpiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function getVerifiedAt(): ?\DateTimeImmutable
    {
        return $this->verifiedAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function markVerified(\DateTimeImmutable $verifiedAt, \DateTimeImmutable $newExpiresAt): void
    {
        $utcTz = new \DateTimeZone('UTC');
        $this->stage = self::STAGE_VERIFIED;
        $this->verifiedAt = $verifiedAt->setTimezone($utcTz);
        $this->expiresAt = $newExpiresAt->setTimezone($utcTz);
    }
}
