<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Http\Controller;

use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Identity\Domain\AccessPolicy;
use App\Identity\Domain\IdentityInvariantException;
use App\Identity\Domain\MfaPolicy;
use App\Identity\Domain\PermissionCatalog;
use App\Identity\Domain\Username;
use App\Identity\Infrastructure\Avatar\AvatarStorageService;
use App\Identity\Infrastructure\Persistence\Repository\UserRepository;
use App\Identity\Infrastructure\Security\SecurityUser;
use App\Identity\Infrastructure\Security\SessionIntegritySubscriber;
use App\SharedKernel\Domain\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class ProfileController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly AvatarStorageService $avatarStorage,
        private readonly SessionIntegritySubscriber $sessionIntegrity,
        private readonly ClockInterface $clock,
        private readonly AuditLoggerInterface $auditLogger,
    ) {
    }

    #[Route('/profile', name: 'app_profile', methods: ['GET'])]
    public function index(): Response
    {
        $securityUser = $this->requireSecurityUser();
        $userEntity = $this->userRepository->findByIdWithRole($securityUser->getId());
        if ($userEntity === null) {
            return $this->redirectToRoute('app_login');
        }

        $effective = $securityUser->getEffectivePermissions();
        $groupedEffective = [];
        foreach (PermissionCatalog::grouped() as $groupName => $definitions) {
            $grantedInGroup = [];
            foreach ($definitions as $definition) {
                if ($effective->allows($definition->key)) {
                    $grantedInGroup[] = $definition;
                }
            }
            if ($grantedInGroup !== []) {
                $groupedEffective[$groupName] = $grantedInGroup;
            }
        }

        return $this->render('identity/profile.html.twig', [
            'profile_user' => $userEntity,
            'grouped_effective_permissions' => $groupedEffective,
            'min_password_length' => AccessPolicy::MIN_PASSWORD_LENGTH,
            'totp_enabled' => $userEntity->hasTotpEnabled(),
            'mfa_mandatory' => MfaPolicy::isMfaMandatory($userEntity->isSuperadmin(), $userEntity->getRole()->getId()),
            'mfa_requires_setup' => MfaPolicy::requiresMandatorySetup(
                $userEntity->isSuperadmin(),
                $userEntity->getRole()->getId(),
                $userEntity->hasTotpEnabled(),
            ),
        ]);
    }

    #[Route('/profile/username', name: 'app_profile_username', methods: ['POST'])]
    public function updateUsername(Request $request): Response
    {
        $securityUser = $this->requireSecurityUser();
        $this->assertValidCsrf('profile_username', $request->request->getString('_token'));

        $userEntity = $this->userRepository->findByIdWithRole($securityUser->getId());
        if ($userEntity === null) {
            return $this->redirectToRoute('app_login');
        }

        try {
            $username = Username::fromString($request->request->getString('username'));
            if ($this->userRepository->existsByUsernameNormalized($username->normalized, $userEntity->getId())) {
                throw new IdentityInvariantException('Dieser Benutzername ist bereits vergeben.');
            }

            $previousUsername = $userEntity->getUsername();
            $userEntity->changeUsername($username->value, $username->normalized, $this->clock->now());
            $this->userRepository->save($userEntity);
            $this->auditLogger->log(new AuditEntry(
                action: 'profile.username.changed',
                actor: $securityUser->toAuditActor(),
                targetType: 'user',
                targetId: $userEntity->getId(),
                context: [
                    'previous_username' => $previousUsername,
                    'new_username' => $username->value,
                ],
                ipAddress: $request->getClientIp(),
            ));
            $this->addFlash('success', 'Benutzername wurde erfolgreich aktualisiert.');
        } catch (IdentityInvariantException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_profile');
    }

    #[Route('/profile/password', name: 'app_profile_password', methods: ['POST'])]
    public function updatePassword(Request $request): Response
    {
        $securityUser = $this->requireSecurityUser();
        $this->assertValidCsrf('profile_password', $request->request->getString('_token'));

        $userEntity = $this->userRepository->findByIdWithRole($securityUser->getId());
        if ($userEntity === null) {
            return $this->redirectToRoute('app_login');
        }

        $currentPassword = $request->request->getString('current_password');
        $newPassword = $request->request->getString('new_password');
        $confirmPassword = $request->request->getString('confirm_password');

        if (!$this->passwordHasher->isPasswordValid($securityUser, $currentPassword)) {
            $this->addFlash('danger', 'Das aktuelle Passwort ist nicht korrekt.');

            return $this->redirectToRoute('app_profile');
        }

        if ($newPassword !== $confirmPassword) {
            $this->addFlash('danger', 'Die beiden neuen Passwoerter stimmen nicht ueberein.');

            return $this->redirectToRoute('app_profile');
        }

        try {
            AccessPolicy::assertValidPassword($newPassword);

            $hashed = $this->passwordHasher->hashPassword($securityUser, $newPassword);
            $userEntity->changePasswordHash($hashed, false, $this->clock->now());
            $this->userRepository->save($userEntity);

            // Keep this session authenticated while immediately invalidating all other sessions.
            $securityUser->applyUpgradedPasswordHash($hashed, false);
            $this->sessionIntegrity->syncSessionFingerprint($request, $hashed);

            $this->auditLogger->log(new AuditEntry(
                action: 'profile.password.changed',
                actor: $securityUser->toAuditActor(),
                targetType: 'user',
                targetId: $userEntity->getId(),
                context: [],
                ipAddress: $request->getClientIp(),
            ));

            $this->addFlash('success', 'Ihr Passwort wurde geaendert. Andere aktive Sitzungen wurden abgemeldet.');
        } catch (IdentityInvariantException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_profile');
    }

    #[Route('/profile/avatar', name: 'app_profile_avatar', methods: ['POST'])]
    public function updateAvatar(Request $request): Response
    {
        $securityUser = $this->requireSecurityUser();
        $this->assertValidCsrf('profile_avatar', $request->request->getString('_token'));

        $userEntity = $this->userRepository->findByIdWithRole($securityUser->getId());
        if ($userEntity === null) {
            return $this->redirectToRoute('app_login');
        }

        if ($request->request->getBoolean('remove')) {
            $this->avatarStorage->delete($userEntity->getAvatarPath());
            $userEntity->setAvatarPath(null, $this->clock->now());
            $this->userRepository->save($userEntity);
            $this->auditLogger->log(new AuditEntry(
                action: 'profile.avatar.removed',
                actor: $securityUser->toAuditActor(),
                targetType: 'user',
                targetId: $userEntity->getId(),
                context: [],
                ipAddress: $request->getClientIp(),
            ));
            $this->addFlash('success', 'Profilbild wurde entfernt.');

            return $this->redirectToRoute('app_profile');
        }

        $file = $request->files->get('avatar');
        if (!$file instanceof UploadedFile) {
            $this->addFlash('danger', 'Bitte waehlen Sie eine Bilddatei (PNG, JPG oder WebP) aus.');

            return $this->redirectToRoute('app_profile');
        }

        try {
            $relativePath = $this->avatarStorage->store('user', $file, $userEntity->getAvatarPath());
            $userEntity->setAvatarPath($relativePath, $this->clock->now());
            $this->userRepository->save($userEntity);
            $this->auditLogger->log(new AuditEntry(
                action: 'profile.avatar.updated',
                actor: $securityUser->toAuditActor(),
                targetType: 'user',
                targetId: $userEntity->getId(),
                context: [],
                ipAddress: $request->getClientIp(),
            ));
            $this->addFlash('success', 'Profilbild wurde sicher neu kodiert und gespeichert.');
        } catch (IdentityInvariantException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_profile');
    }

    private function requireSecurityUser(): SecurityUser
    {
        $user = $this->getUser();
        if (!$user instanceof SecurityUser) {
            throw new AccessDeniedHttpException('Anmeldung erforderlich.');
        }

        return $user;
    }

    private function assertValidCsrf(string $tokenId, string $token): void
    {
        if (!$this->isCsrfTokenValid($tokenId, $token)) {
            throw new AccessDeniedHttpException('Ungueltiges Sicherheits-Token (CSRF).');
        }
    }
}
