<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Contracts\Audit\AuditActor;
use App\Identity\Domain\EffectivePermissions;
use App\Identity\Domain\MfaPolicy;
use App\Identity\Infrastructure\Persistence\Entity\UserEntity;
use Symfony\Component\Security\Core\User\EquatableInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final class SecurityUser implements UserInterface, PasswordAuthenticatedUserInterface, EquatableInterface
{
    private string $id;
    private string $username;
    private ?string $email;
    private string $passwordHash;
    private string $passwordFingerprint;
    private bool $isActive;
    private bool $isSuperadmin;
    private bool $mustChangePassword;
    private string $roleId;
    private string $roleName;
    private ?string $avatarPath;
    private EffectivePermissions $effectivePermissions;
    private bool $totpEnabled;
    private int $passkeyCount;

    public function __construct(
        string $id,
        string $username,
        ?string $email,
        string $passwordHash,
        bool $isActive,
        bool $isSuperadmin,
        bool $mustChangePassword,
        string $roleId,
        string $roleName,
        ?string $avatarPath,
        EffectivePermissions $effectivePermissions,
        bool $totpEnabled = false,
        int $passkeyCount = 0,
    ) {
        $this->id = $id;
        $this->username = $username;
        $this->email = $email;
        $this->passwordHash = $passwordHash;
        $this->passwordFingerprint = hash('sha256', $passwordHash);
        $this->isActive = $isActive;
        $this->isSuperadmin = $isSuperadmin;
        $this->mustChangePassword = $mustChangePassword;
        $this->roleId = $roleId;
        $this->roleName = $roleName;
        $this->avatarPath = $avatarPath;
        $this->effectivePermissions = $effectivePermissions;
        $this->totpEnabled = $totpEnabled;
        $this->passkeyCount = $passkeyCount;
    }

    public static function fromEntity(UserEntity $entity, int $passkeyCount = 0): self
    {
        return new self(
            id: $entity->getId(),
            username: $entity->getUsername(),
            email: $entity->getEmail(),
            passwordHash: $entity->getPasswordHash(),
            isActive: $entity->isActive(),
            isSuperadmin: $entity->isSuperadmin(),
            mustChangePassword: $entity->mustChangePassword(),
            roleId: $entity->getRole()->getId(),
            roleName: $entity->getRole()->getName(),
            avatarPath: $entity->getAvatarPath(),
            effectivePermissions: $entity->resolveEffectivePermissions(),
            totpEnabled: $entity->hasTotpEnabled(),
            passkeyCount: $passkeyCount,
        );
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

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function isSuperadmin(): bool
    {
        return $this->isSuperadmin;
    }

    public function mustChangePassword(): bool
    {
        return $this->mustChangePassword;
    }

    public function getRoleId(): string
    {
        return $this->roleId;
    }

    public function getRoleName(): string
    {
        return $this->roleName;
    }

    public function getAvatarPath(): ?string
    {
        return $this->avatarPath;
    }

    public function getEffectivePermissions(): EffectivePermissions
    {
        return $this->effectivePermissions;
    }

    public function hasTotpEnabled(): bool
    {
        return $this->totpEnabled;
    }

    public function getPasskeyCount(): int
    {
        return $this->passkeyCount;
    }

    public function hasActiveMfa(): bool
    {
        return MfaPolicy::hasActiveMfa($this->totpEnabled, $this->passkeyCount);
    }

    public function toAuditActor(): AuditActor
    {
        return AuditActor::staff(
            userId: $this->id,
            username: $this->username,
            roleId: $this->roleId,
            roleName: $this->roleName,
            isSuperadmin: $this->isSuperadmin,
        );
    }

    public function getUserIdentifier(): string
    {
        assert($this->id !== '');

        return $this->id;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        $roles = ['ROLE_USER'];
        if ($this->isSuperadmin) {
            $roles[] = 'ROLE_SUPERADMIN';
        }

        return $roles;
    }

    public function getPassword(): string
    {
        return $this->passwordHash;
    }

    public function applyUpgradedPasswordHash(string $newPasswordHash, ?bool $mustChangePassword = null): void
    {
        $this->passwordHash = $newPasswordHash;
        $this->passwordFingerprint = hash('sha256', $newPasswordHash);
        if ($mustChangePassword !== null) {
            $this->mustChangePassword = $mustChangePassword;
        }
    }

    public function eraseCredentials(): void
    {
    }

    public function isEqualTo(UserInterface $user): bool
    {
        if (!$user instanceof self) {
            return false;
        }

        return $this->id === $user->id
            && $this->isActive === $user->isActive
            && $this->isSuperadmin === $user->isSuperadmin
            && hash_equals($this->passwordFingerprint, $user->passwordFingerprint);
    }

    /**
     * Never persist raw password hashes in session storage.
     *
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'email' => $this->email,
            'passwordFingerprint' => $this->passwordFingerprint,
            'isActive' => $this->isActive,
            'isSuperadmin' => $this->isSuperadmin,
            'mustChangePassword' => $this->mustChangePassword,
            'roleId' => $this->roleId,
            'roleName' => $this->roleName,
            'avatarPath' => $this->avatarPath,
            'totpEnabled' => $this->totpEnabled,
            'passkeyCount' => $this->passkeyCount,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function __unserialize(array $data): void
    {
        $this->id = is_string($data['id'] ?? null) ? $data['id'] : '';
        $this->username = is_string($data['username'] ?? null) ? $data['username'] : '';
        $this->email = is_string($data['email'] ?? null) ? $data['email'] : null;
        $this->passwordHash = '';
        $this->passwordFingerprint = is_string($data['passwordFingerprint'] ?? null) ? $data['passwordFingerprint'] : '';
        $this->isActive = (bool) ($data['isActive'] ?? false);
        $this->isSuperadmin = (bool) ($data['isSuperadmin'] ?? false);
        $this->mustChangePassword = (bool) ($data['mustChangePassword'] ?? false);
        $this->roleId = is_string($data['roleId'] ?? null) ? $data['roleId'] : '';
        $this->roleName = is_string($data['roleName'] ?? null) ? $data['roleName'] : '';
        $this->avatarPath = is_string($data['avatarPath'] ?? null) ? $data['avatarPath'] : null;
        $this->totpEnabled = (bool) ($data['totpEnabled'] ?? false);
        $this->passkeyCount = is_int($data['passkeyCount'] ?? null) ? $data['passkeyCount'] : 0;
        $this->effectivePermissions = EffectivePermissions::resolve([], [], false);
    }
}
