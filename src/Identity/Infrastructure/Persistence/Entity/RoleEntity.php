<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Persistence\Entity;

use App\Identity\Infrastructure\Persistence\Repository\RoleRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RoleRepository::class)]
#[ORM\Table(name: 'roles')]
#[ORM\UniqueConstraint(name: 'uniq_roles_name', columns: ['name'])]
class RoleEntity
{
    #[ORM\Id]
    #[ORM\Column(type: Types::STRING, length: 64)]
    private string $id;

    #[ORM\Column(type: Types::STRING, length: 100)]
    private string $name;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $description;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $permissions;

    #[ORM\Column(name: 'avatar_path', type: Types::STRING, length: 255, nullable: true)]
    private ?string $avatarPath = null;

    #[ORM\Column(name: 'is_system', type: Types::BOOLEAN)]
    private bool $isSystem;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    /**
     * @param list<string> $permissions
     */
    public function __construct(
        string $id,
        string $name,
        ?string $description,
        array $permissions,
        bool $isSystem,
        \DateTimeImmutable $now,
    ) {
        $utcNow = $now->setTimezone(new \DateTimeZone('UTC'));

        $this->id = $id;
        $this->name = $name;
        $this->description = $description;
        $this->permissions = $permissions;
        $this->isSystem = $isSystem;
        $this->createdAt = $utcNow;
        $this->updatedAt = $utcNow;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    /**
     * @return list<string>
     */
    public function getPermissions(): array
    {
        return $this->permissions;
    }

    public function getAvatarPath(): ?string
    {
        return $this->avatarPath;
    }

    public function isSystem(): bool
    {
        return $this->isSystem;
    }

    /**
     * @param list<string> $permissions
     */
    public function updateDetails(
        string $name,
        ?string $description,
        array $permissions,
        \DateTimeImmutable $now,
    ): void {
        $this->name = $name;
        $this->description = $description;
        $this->permissions = $permissions;
        $this->updatedAt = $now->setTimezone(new \DateTimeZone('UTC'));
    }

    public function setAvatarPath(?string $avatarPath, \DateTimeImmutable $now): void
    {
        $this->avatarPath = $avatarPath;
        $this->updatedAt = $now->setTimezone(new \DateTimeZone('UTC'));
    }
}
