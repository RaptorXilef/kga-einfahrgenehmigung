<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Persistence\Entity;

use App\Permit\Infrastructure\Persistence\Repository\HistoryAccessTokenRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: HistoryAccessTokenRepository::class)]
#[ORM\Table(name: 'history_access_tokens')]
#[ORM\UniqueConstraint(name: 'uniq_hat_token_hash', columns: ['token_hash'])]
#[ORM\Index(name: 'idx_hat_email_bi', columns: ['email_blind_index'])]
#[ORM\Index(name: 'idx_hat_expires_at', columns: ['expires_at'])]
class HistoryAccessTokenEntity
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', type: Types::STRING, length: 36)]
    private string $id;

    #[ORM\Column(name: 'token_hash', type: Types::STRING, length: 64)]
    private string $tokenHash;

    #[ORM\Column(name: 'email_blind_index', type: Types::STRING, length: 64)]
    private string $emailBlindIndex;

    #[ORM\Column(name: 'expires_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $expiresAt;

    #[ORM\Column(name: 'consumed_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $consumedAt = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        string $id,
        string $tokenHash,
        string $emailBlindIndex,
        \DateTimeImmutable $expiresAt,
        \DateTimeImmutable $now,
    ) {
        $utcTz = new \DateTimeZone('UTC');

        $this->id = $id;
        $this->tokenHash = $tokenHash;
        $this->emailBlindIndex = $emailBlindIndex;
        $this->expiresAt = $expiresAt->setTimezone($utcTz);
        $this->createdAt = $now->setTimezone($utcTz);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getExpiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }
}
