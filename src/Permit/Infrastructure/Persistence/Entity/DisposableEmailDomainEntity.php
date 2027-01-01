<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Persistence\Entity;

use App\Permit\Infrastructure\Persistence\Repository\DisposableEmailDomainRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DisposableEmailDomainRepository::class)]
#[ORM\Table(name: 'disposable_email_domains')]
#[ORM\UniqueConstraint(name: 'uniq_ded_domain', columns: ['domain'])]
#[ORM\Index(name: 'idx_ded_list_type', columns: ['list_type'])]
#[ORM\Index(name: 'idx_ded_source', columns: ['source'])]
class DisposableEmailDomainEntity
{
    public const string LIST_BLOCK = 'block';
    public const string LIST_ALLOW = 'allow';

    public const string SOURCE_SYNC = 'sync';
    public const string SOURCE_MANUAL = 'manual';
    public const string SOURCE_BUILTIN = 'builtin';

    #[ORM\Id]
    #[ORM\Column(name: 'id', type: Types::STRING, length: 36)]
    private string $id;

    #[ORM\Column(name: 'domain', type: Types::STRING, length: 191)]
    private string $domain;

    #[ORM\Column(name: 'list_type', type: Types::STRING, length: 16)]
    private string $listType;

    #[ORM\Column(name: 'source', type: Types::STRING, length: 24)]
    private string $source;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        string $id,
        string $domain,
        string $listType,
        string $source,
        \DateTimeImmutable $updatedAt,
    ) {
        $this->id = $id;
        $this->domain = strtolower(trim($domain));
        $this->listType = $listType;
        $this->source = $source;
        $this->updatedAt = $updatedAt->setTimezone(new \DateTimeZone('UTC'));
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getDomain(): string
    {
        return $this->domain;
    }

    public function getListType(): string
    {
        return $this->listType;
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function isAllowList(): bool
    {
        return $this->listType === self::LIST_ALLOW;
    }

    public function isManual(): bool
    {
        return $this->source === self::SOURCE_MANUAL;
    }

    public function markSynced(\DateTimeImmutable $at): void
    {
        $this->listType = self::LIST_BLOCK;
        $this->source = self::SOURCE_SYNC;
        $this->updatedAt = $at->setTimezone(new \DateTimeZone('UTC'));
    }
}
