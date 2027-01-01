<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Infrastructure\Persistence\Repository\UserRepository;
use App\SharedKernel\Domain\ClockInterface;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * @implements UserProviderInterface<SecurityUser>
 */
final readonly class StaffUserProvider implements UserProviderInterface, PasswordUpgraderInterface
{
    public function __construct(
        private UserRepository $userRepository,
        private ClockInterface $clock,
    ) {
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $loaded = $this->userRepository->findByLoginIdentifierWithRoleAndPasskeyCount($identifier);
        if ($loaded === null) {
            $exception = new UserNotFoundException('Benutzerkonto nicht gefunden.');
            $exception->setUserIdentifier($identifier);
            throw $exception;
        }

        return SecurityUser::fromEntity($loaded['user'], $loaded['passkeyCount']);
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof SecurityUser) {
            throw new UnsupportedUserException(sprintf('Nicht unterstuetzter Benutzertyp "%s".', $user::class));
        }

        $loaded = $this->userRepository->findByIdWithRoleAndPasskeyCount($user->getId());
        if ($loaded === null) {
            $exception = new UserNotFoundException('Benutzerkonto existiert nicht mehr.');
            $exception->setUserIdentifier($user->getUserIdentifier());
            throw $exception;
        }

        return SecurityUser::fromEntity($loaded['user'], $loaded['passkeyCount']);
    }

    public function supportsClass(string $class): bool
    {
        return $class === SecurityUser::class || is_subclass_of($class, SecurityUser::class);
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof SecurityUser) {
            return;
        }

        $entity = $this->userRepository->findByIdWithRole($user->getId());
        if ($entity === null) {
            return;
        }

        $entity->changePasswordHash($newHashedPassword, $entity->mustChangePassword(), $this->clock->now());
        $this->userRepository->save($entity);
        $user->applyUpgradedPasswordHash($newHashedPassword);
    }
}
