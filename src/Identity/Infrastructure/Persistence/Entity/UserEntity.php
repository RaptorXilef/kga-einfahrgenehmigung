<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Persistence\Entity;

use App\Identity\Domain\EffectivePermissions;
use App\Identity\Infrastructure\Persistence\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'uniq_users_username_normalized', columns: ['username_normalized'])]
#[ORM\UniqueConstraint(name: 'uniq_users_email', columns: ['email'])]
#[ORM\Index(name: 'idx_users_role_id', columns: ['role_id'])]
#[ORM\Index(name: 'idx_users_active_superadmin', columns: ['is_active', 'is_superadmin'])]
class UserEntity
{
    #[ORM\Id]
    #[ORM\Column(type: Types::STRING, length: 36)]
    private string $id;

    #[ORM\Column(type: Types::STRING, length: 80)]
    private string $username;

    #[ORM\Column(name: 'username_normalized', type: Types::STRING, length: 80)]
    private string $usernameNormalized;

    #[ORM\Column(type: Types::STRING, length: 180, nullable: true)]
    private ?string $email;

    #[ORM\Column(name: 'password_hash', type: Types::STRING, length: 255)]
    private string $passwordHash;

    #[ORM\ManyToOne(targetEntity: RoleEntity::class)]
    #[ORM\JoinColumn(name: 'role_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private RoleEntity $role;

    /** @var list<string> */
    #[ORM\Column(name: 'direct_permissions', type: Types::JSON)]
    private array $directPermissions;

    #[ORM\Column(name: 'is_superadmin', type: Types::BOOLEAN)]
    private bool $isSuperadmin;

    #[ORM\Column(name: 'is_active', type: Types::BOOLEAN)]
    private bool $isActive;

    #[ORM\Column(name: 'must_change_password', type: Types::BOOLEAN)]
    private bool $mustChangePassword;

    #[ORM\Column(name: 'avatar_path', type: Types::STRING, length: 255, nullable: true)]
    private ?string $avatarPath = null;

    #[ORM\Column(name: 'last_seen_changelog', type: Types::STRING, length: 32, nullable: true)]
    private ?string $lastSeenChangelog = null;

    #[ORM\Column(name: 'totp_secret_encrypted', type: Types::TEXT, nullable: true)]
    private ?string $totpSecretEncrypted = null;

    #[ORM\Column(name: 'totp_enabled_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $totpEnabledAt = null;

    #[ORM\Column(name: 'totp_last_used_slice', type: Types::INTEGER, nullable: true)]
    private ?int $totpLastUsedSlice = null;

    /** @var list<string>|null */
    #[ORM\Column(name: 'recovery_codes_json', type: Types::JSON, nullable: true)]
    private ?array $recoveryCodesJson = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    /**
     * @param list<string> $directPermissions
     */
    public function __construct(
        string $id,
        string $username,
        string $usernameNormalized,
        ?string $email,
        string $passwordHash,
        RoleEntity $role,
        array $directPermissions,
        bool $isSuperadmin,
        bool $isActive,
        bool $mustChangePassword,
        \DateTimeImmutable $now,
    ) {
        $utcNow = $now->setTimezone(new \DateTimeZone('UTC'));

        $this->id = $id;
        $this->username = $username;
        $this->usernameNormalized = $usernameNormalized;
        $this->email = $email !== null ? mb_strtolower(trim($email), 'UTF-8') : null;
        $this->passwordHash = $passwordHash;
        $this->role = $role;
        $this->directPermissions = $directPermissions;
        $this->isSuperadmin = $isSuperadmin;
        $this->isActive = $isActive;
        $this->mustChangePassword = $mustChangePassword;
        $this->createdAt = $utcNow;
        $this->updatedAt = $utcNow;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }

    public function getRole(): RoleEntity
    {
        return $this->role;
    }

    /**
     * @return list<string>
     */
    public function getDirectPermissions(): array
    {
        return $this->directPermissions;
    }

    public function isSuperadmin(): bool
    {
        return $this->isSuperadmin;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function mustChangePassword(): bool
    {
        return $this->mustChangePassword;
    }

    public function getAvatarPath(): ?string
    {
        return $this->avatarPath;
    }

    public function getTotpSecretEncrypted(): ?string
    {
        return $this->totpSecretEncrypted;
    }

    public function getTotpEnabledAt(): ?\DateTimeImmutable
    {
        return $this->totpEnabledAt;
    }

    public function getTotpLastUsedSlice(): ?int
    {
        return $this->totpLastUsedSlice;
    }

    /**
     * @return list<string>|null
     */
    public function getRecoveryCodesJson(): ?array
    {
        return $this->recoveryCodesJson;
    }

    public function hasTotpEnabled(): bool
    {
        return $this->totpSecretEncrypted !== null && $this->totpSecretEncrypted !== '' && $this->totpEnabledAt !== null;
    }

    public function getRemainingRecoveryCodeCount(): int
    {
        return $this->recoveryCodesJson !== null ? count($this->recoveryCodesJson) : 0;
    }

    public function resolveEffectivePermissions(): EffectivePermissions
    {
        return EffectivePermissions::resolve(
            $this->role->getPermissions(),
            $this->directPermissions,
            $this->isSuperadmin,
        );
    }

    /**
     * @param list<string> $directPermissions
     */
    public function updateAccount(
        string $username,
        string $usernameNormalized,
        ?string $email,
        RoleEntity $role,
        array $directPermissions,
        bool $isSuperadmin,
        bool $isActive,
        bool $mustChangePassword,
        \DateTimeImmutable $now,
    ): void {
        $this->username = $username;
        $this->usernameNormalized = $usernameNormalized;
        $this->email = $email !== null ? mb_strtolower(trim($email), 'UTF-8') : null;
        $this->role = $role;
        $this->directPermissions = $directPermissions;
        $this->isSuperadmin = $isSuperadmin;
        $this->isActive = $isActive;
        $this->mustChangePassword = $mustChangePassword;
        $this->updatedAt = $now->setTimezone(new \DateTimeZone('UTC'));
    }

    public function changeUsername(string $username, string $usernameNormalized, \DateTimeImmutable $now): void
    {
        $this->username = $username;
        $this->usernameNormalized = $usernameNormalized;
        $this->updatedAt = $now->setTimezone(new \DateTimeZone('UTC'));
    }

    public function changePasswordHash(
        string $newPasswordHash,
        bool $mustChangePassword,
        \DateTimeImmutable $now,
    ): void {
        $this->passwordHash = $newPasswordHash;
        $this->mustChangePassword = $mustChangePassword;
        $this->updatedAt = $now->setTimezone(new \DateTimeZone('UTC'));
    }

    public function setAvatarPath(?string $avatarPath, \DateTimeImmutable $now): void
    {
        $this->avatarPath = $avatarPath;
        $this->updatedAt = $now->setTimezone(new \DateTimeZone('UTC'));
    }

    /**
     * @param list<string> $hashedRecoveryCodes
     */
    public function enableTotp(
        string $encryptedSecret,
        ?int $initialSlice,
        array $hashedRecoveryCodes,
        \DateTimeImmutable $now,
    ): void {
        $utcNow = $now->setTimezone(new \DateTimeZone('UTC'));
        $this->totpSecretEncrypted = $encryptedSecret;
        $this->totpEnabledAt = $utcNow;
        $this->totpLastUsedSlice = $initialSlice;
        $this->recoveryCodesJson = $hashedRecoveryCodes;
        $this->updatedAt = $utcNow;
    }

    public function disableTotp(\DateTimeImmutable $now): void
    {
        $this->totpSecretEncrypted = null;
        $this->totpEnabledAt = null;
        $this->totpLastUsedSlice = null;
        $this->recoveryCodesJson = null;
        $this->updatedAt = $now->setTimezone(new \DateTimeZone('UTC'));
    }

    public function markTotpSliceUsed(int $slice, \DateTimeImmutable $now): void
    {
        $this->totpLastUsedSlice = $slice;
        $this->updatedAt = $now->setTimezone(new \DateTimeZone('UTC'));
    }

    /**
     * @param list<string> $hashedRecoveryCodes
     */
    public function replaceRecoveryCodes(array $hashedRecoveryCodes, \DateTimeImmutable $now): void
    {
        $this->recoveryCodesJson = $hashedRecoveryCodes;
        $this->updatedAt = $now->setTimezone(new \DateTimeZone('UTC'));
    }
}
