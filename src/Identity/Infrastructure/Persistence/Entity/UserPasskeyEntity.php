<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Persistence\Entity;

use App\Identity\Infrastructure\Persistence\Repository\UserPasskeyRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserPasskeyRepository::class)]
#[ORM\Table(name: 'user_passkeys')]
#[ORM\UniqueConstraint(name: 'uniq_user_passkeys_credential_id_hash', columns: ['credential_id_hash'])]
#[ORM\Index(name: 'idx_user_passkeys_user_id', columns: ['user_id'])]
class UserPasskeyEntity
{
    #[ORM\Id]
    #[ORM\Column(type: Types::STRING, length: 36)]
    private string $id;

    #[ORM\ManyToOne(targetEntity: UserEntity::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private UserEntity $user;

    #[ORM\Column(name: 'credential_id_hash', type: Types::STRING, length: 64)]
    private string $credentialIdHash;

    #[ORM\Column(name: 'credential_id_b64', type: Types::TEXT)]
    private string $credentialIdB64;

    #[ORM\Column(name: 'credential_record_json', type: Types::TEXT)]
    private string $credentialRecordJson;

    #[ORM\Column(type: Types::STRING, length: 100)]
    private string $label;

    #[ORM\Column(name: 'sign_count', type: Types::INTEGER, options: ['default' => 0])]
    private int $signCount;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'last_used_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastUsedAt = null;

    public function __construct(
        string $id,
        UserEntity $user,
        string $credentialIdHash,
        string $credentialIdB64,
        string $credentialRecordJson,
        string $label,
        int $signCount,
        \DateTimeImmutable $now,
    ) {
        $this->id = $id;
        $this->user = $user;
        $this->credentialIdHash = $credentialIdHash;
        $this->credentialIdB64 = $credentialIdB64;
        $this->credentialRecordJson = $credentialRecordJson;
        $this->label = $label;
        $this->signCount = max(0, $signCount);
        $this->createdAt = $now->setTimezone(new \DateTimeZone('UTC'));
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getUser(): UserEntity
    {
        return $this->user;
    }

    public function getCredentialIdHash(): string
    {
        return $this->credentialIdHash;
    }

    public function getCredentialIdB64(): string
    {
        return $this->credentialIdB64;
    }

    public function getCredentialRecordJson(): string
    {
        return $this->credentialRecordJson;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getSignCount(): int
    {
        return $this->signCount;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getLastUsedAt(): ?\DateTimeImmutable
    {
        return $this->lastUsedAt;
    }

    public function recordUsage(string $updatedCredentialRecordJson, int $signCount, \DateTimeImmutable $now): void
    {
        $this->credentialRecordJson = $updatedCredentialRecordJson;
        $this->signCount = max(0, $signCount);
        $this->lastUsedAt = $now->setTimezone(new \DateTimeZone('UTC'));
    }
}
