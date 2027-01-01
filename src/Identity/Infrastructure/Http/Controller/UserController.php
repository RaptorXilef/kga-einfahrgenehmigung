<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Http\Controller;

use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Identity\Domain\AccessPolicy;
use App\Identity\Domain\IdentityInvariantException;
use App\Identity\Domain\PermissionCatalog;
use App\Identity\Domain\Username;
use App\Identity\Infrastructure\Avatar\AvatarStorageService;
use App\Identity\Infrastructure\Persistence\Entity\UserEntity;
use App\Identity\Infrastructure\Persistence\Repository\RoleRepository;
use App\Identity\Infrastructure\Persistence\Repository\UserRepository;
use App\Identity\Infrastructure\Security\SecurityUser;
use App\Identity\Infrastructure\Security\SessionIntegritySubscriber;
use App\Identity\Infrastructure\Security\StepUpService;
use App\SharedKernel\Domain\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[IsGranted(PermissionCatalog::SYSTEM_USERS_MANAGE)]
final class UserController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly RoleRepository $roleRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly AvatarStorageService $avatarStorage,
        private readonly SessionIntegritySubscriber $sessionIntegrity,
        private readonly StepUpService $stepUpService,
        private readonly ClockInterface $clock,
        private readonly AuditLoggerInterface $auditLogger,
    ) {
    }

    #[Route('/users', name: 'app_users_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $actor = $this->requireSecurityUser();
        $actorPerms = $actor->getEffectivePermissions();

        $search = trim($request->query->getString('q'));
        $roleFilter = trim($request->query->getString('role'));
        $statusFilter = trim($request->query->getString('status'));
        if (!in_array($statusFilter, ['', 'active', 'inactive'], true)) {
            $statusFilter = '';
        }

        $users = $this->userRepository->findFilteredWithRoles($search, $roleFilter, $statusFilter);
        $roles = $this->roleRepository->findAllOrdered();
        $activeSuperadminCount = $this->userRepository->countActiveSuperadmins();

        $assignableRoles = [];
        foreach ($roles as $role) {
            if ($actorPerms->isSuperadmin() || $this->actorCanGrantAll($actorPerms->canGrant(...), $role->getPermissions())) {
                $assignableRoles[] = $role;
            }
        }

        $grantablePermissionGroups = [];
        foreach (PermissionCatalog::grouped() as $groupName => $definitions) {
            $allowedDefs = [];
            foreach ($definitions as $definition) {
                if ($actorPerms->canGrant($definition->key)) {
                    $allowedDefs[] = $definition;
                }
            }
            if ($allowedDefs !== []) {
                $grantablePermissionGroups[$groupName] = $allowedDefs;
            }
        }

        $userRows = [];
        foreach ($users as $user) {
            $targetExistingPerms = array_merge($user->getRole()->getPermissions(), $user->getDirectPermissions());
            $canEdit = AccessPolicy::canEditUser($actorPerms, $user->isSuperadmin())
                && ($actorPerms->isSuperadmin() || $actor->getId() === $user->getId() || $this->actorCanGrantAll($actorPerms->canGrant(...), $targetExistingPerms));

            $canDelete = AccessPolicy::canDeleteUser(
                $actorPerms,
                $actor->getId(),
                $user->getId(),
                $user->isSuperadmin(),
                $user->isActive(),
                $activeSuperadminCount,
            ) && ($actorPerms->isSuperadmin() || $this->actorCanGrantAll($actorPerms->canGrant(...), $targetExistingPerms));

            $userRows[] = [
                'user' => $user,
                'canEdit' => $canEdit,
                'canDelete' => $canDelete,
                'isSelf' => $actor->getId() === $user->getId(),
                'directPermissionsCsv' => implode(',', $user->getDirectPermissions()),
            ];
        }

        return $this->render('identity/users.html.twig', [
            'user_rows' => $userRows,
            'all_roles' => $roles,
            'assignable_roles' => $assignableRoles,
            'grantable_permission_groups' => $grantablePermissionGroups,
            'filters' => [
                'q' => $search,
                'role' => $roleFilter,
                'status' => $statusFilter,
            ],
            'actor_is_superadmin' => $actorPerms->isSuperadmin(),
            'min_password_length' => AccessPolicy::MIN_PASSWORD_LENGTH,
            'step_up_active' => $this->stepUpService->isVerified($request),
        ]);
    }

    #[Route('/users/save', name: 'app_users_save', methods: ['POST'])]
    public function save(Request $request): Response
    {
        $actor = $this->requireSecurityUser();
        $this->assertValidCsrf('user_save', $request->request->getString('_token'));

        $actorPerms = $actor->getEffectivePermissions();
        $id = trim($request->request->getString('id'));
        $rawUsername = $request->request->getString('username');
        $rawEmail = trim($request->request->getString('email'));
        $roleId = trim($request->request->getString('role_id'));
        $rawDirectPermissions = $this->extractStringList($request->request->all('direct_permissions'));
        $isActive = $request->request->getBoolean('is_active');
        $mustChangePassword = $request->request->getBoolean('must_change_password');
        $isSuperadmin = $request->request->getBoolean('is_superadmin');
        $plainPassword = $request->request->getString('password');

        $existingUser = $id !== '' ? $this->userRepository->findByIdWithRole($id) : null;
        if ($id !== '' && $existingUser === null) {
            $this->addFlash('danger', 'Das ausgewaehlte Benutzerkonto wurde nicht gefunden.');

            return $this->redirectToRoute('app_users_index');
        }

        $role = $this->roleRepository->findById($roleId);
        if ($role === null) {
            $this->addFlash('danger', 'Bitte waehlen Sie eine gueltige Rolle aus.');

            return $this->redirectToRoute('app_users_index');
        }

        if ($this->requiresStepUpForSave($existingUser, $roleId, $rawDirectPermissions, $isSuperadmin, $isActive)) {
            $stepUpRedirect = $this->stepUpService->requireOrRedirect($request, $this->generateUrl('app_users_index'));
            if ($stepUpRedirect !== null) {
                return $stepUpRedirect;
            }
        }

        try {
            $username = Username::fromString($rawUsername);
            if ($this->userRepository->existsByUsernameNormalized($username->normalized, $existingUser?->getId())) {
                throw new IdentityInvariantException('Dieser Benutzername wird bereits verwendet.');
            }

            $email = null;
            if ($rawEmail !== '') {
                $normalizedEmail = mb_strtolower($rawEmail, 'UTF-8');
                if (filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL) === false) {
                    throw new IdentityInvariantException('Bitte geben Sie eine gueltige E-Mail-Adresse an.');
                }
                if ($this->userRepository->existsByEmail($normalizedEmail, $existingUser?->getId())) {
                    throw new IdentityInvariantException('Diese E-Mail-Adresse wird bereits verwendet.');
                }
                $email = $normalizedEmail;
            }

            if ($existingUser !== null && !$actorPerms->isSuperadmin() && $existingUser->getId() !== $actor->getId()) {
                $targetExistingPerms = array_merge($existingUser->getRole()->getPermissions(), $existingUser->getDirectPermissions());
                if (!$this->actorCanGrantAll($actorPerms->canGrant(...), $targetExistingPerms)) {
                    throw new IdentityInvariantException('Sie koennen kein Konto bearbeiten, das weitergehende Rechte als Ihr eigenes Konto besitzt.');
                }
            }

            $activeSuperadminCount = $this->userRepository->countActiveSuperadmins();

            AccessPolicy::assertCanSaveUser(
                actorPermissions: $actorPerms,
                actorUserId: $actor->getId(),
                targetUserId: $existingUser?->getId(),
                targetIsSuperadmin: $existingUser?->isSuperadmin() ?? false,
                targetIsActive: $existingUser?->isActive() ?? false,
                newRolePermissions: $role->getPermissions(),
                newDirectPermissions: $rawDirectPermissions,
                newIsSuperadmin: $isSuperadmin,
                newIsActive: $isActive,
                activeSuperadminCount: $activeSuperadminCount,
            );

            $cleanDirectPermissions = PermissionCatalog::filterValid($rawDirectPermissions, allowWildcard: false);
            $now = $this->clock->now();

            if ($existingUser === null) {
                AccessPolicy::assertValidPassword($plainPassword);
                $userEntity = new UserEntity(
                    id: Uuid::v4()->toRfc4122(),
                    username: $username->value,
                    usernameNormalized: $username->normalized,
                    email: $email,
                    passwordHash: '',
                    role: $role,
                    directPermissions: $cleanDirectPermissions,
                    isSuperadmin: $isSuperadmin,
                    isActive: $isActive,
                    mustChangePassword: $mustChangePassword,
                    now: $now,
                );
                $hashed = $this->passwordHasher->hashPassword(SecurityUser::fromEntity($userEntity), $plainPassword);
                $userEntity->changePasswordHash($hashed, $mustChangePassword, $now);
                $this->userRepository->save($userEntity);
                $this->auditLogger->log(new AuditEntry(
                    action: 'user.created',
                    actor: $actor->toAuditActor(),
                    targetType: 'user',
                    targetId: $userEntity->getId(),
                    context: [
                        'username' => $userEntity->getUsername(),
                        'role_id' => $role->getId(),
                        'is_superadmin' => $isSuperadmin,
                        'is_active' => $isActive,
                    ],
                    ipAddress: $request->getClientIp(),
                ));
                $this->addFlash('success', sprintf('Benutzerkonto "%s" wurde erstellt.', $userEntity->getUsername()));
            } else {
                $wasActive = $existingUser->isActive();
                $existingUser->updateAccount(
                    username: $username->value,
                    usernameNormalized: $username->normalized,
                    email: $email,
                    role: $role,
                    directPermissions: $cleanDirectPermissions,
                    isSuperadmin: $isSuperadmin,
                    isActive: $isActive,
                    mustChangePassword: $mustChangePassword,
                    now: $now,
                );
                $this->userRepository->save($existingUser);
                $this->auditLogger->log(new AuditEntry(
                    action: 'user.updated',
                    actor: $actor->toAuditActor(),
                    targetType: 'user',
                    targetId: $existingUser->getId(),
                    context: [
                        'username' => $existingUser->getUsername(),
                        'role_id' => $role->getId(),
                        'is_superadmin' => $isSuperadmin,
                        'is_active' => $isActive,
                    ],
                    ipAddress: $request->getClientIp(),
                ));
                if ($wasActive !== $isActive) {
                    $this->auditLogger->log(new AuditEntry(
                        action: $isActive ? 'user.activated' : 'user.deactivated',
                        actor: $actor->toAuditActor(),
                        targetType: 'user',
                        targetId: $existingUser->getId(),
                        context: ['username' => $existingUser->getUsername()],
                        ipAddress: $request->getClientIp(),
                    ));
                }
                $this->addFlash('success', sprintf('Benutzerkonto "%s" wurde aktualisiert.', $existingUser->getUsername()));
            }
        } catch (IdentityInvariantException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_users_index');
    }

    #[Route('/users/{id}/password', name: 'app_users_password', methods: ['POST'])]
    public function resetPassword(string $id, Request $request): Response
    {
        $actor = $this->requireSecurityUser();
        $this->assertValidCsrf('user_password_'.$id, $request->request->getString('_token'));

        $stepUpRedirect = $this->stepUpService->requireOrRedirect($request, $this->generateUrl('app_users_index'));
        if ($stepUpRedirect !== null) {
            return $stepUpRedirect;
        }

        $target = $this->userRepository->findByIdWithRole($id);
        if ($target === null) {
            $this->addFlash('danger', 'Das ausgewaehlte Benutzerkonto wurde nicht gefunden.');

            return $this->redirectToRoute('app_users_index');
        }

        $actorPerms = $actor->getEffectivePermissions();
        $newPassword = $request->request->getString('new_password');
        $mustChangePassword = $request->request->getBoolean('must_change_password');

        try {
            if (!$actorPerms->isSuperadmin() && $target->getId() !== $actor->getId()) {
                $targetExistingPerms = array_merge($target->getRole()->getPermissions(), $target->getDirectPermissions());
                if (!$this->actorCanGrantAll($actorPerms->canGrant(...), $targetExistingPerms)) {
                    throw new IdentityInvariantException('Sie koennen das Passwort eines Kontos mit weitergehenden Rechten nicht zuruecksetzen.');
                }
            }

            AccessPolicy::assertCanResetUserPassword($actorPerms, $target->isSuperadmin(), $newPassword);

            $hashed = $this->passwordHasher->hashPassword(SecurityUser::fromEntity($target), $newPassword);
            $target->changePasswordHash($hashed, $mustChangePassword, $this->clock->now());
            $this->userRepository->save($target);

            if ($target->getId() === $actor->getId()) {
                $actor->applyUpgradedPasswordHash($hashed, $mustChangePassword);
                $this->sessionIntegrity->syncSessionFingerprint($request, $hashed);
            }

            $this->auditLogger->log(new AuditEntry(
                action: 'user.password_reset',
                actor: $actor->toAuditActor(),
                targetType: 'user',
                targetId: $target->getId(),
                context: [
                    'username' => $target->getUsername(),
                    'must_change_password' => $mustChangePassword,
                ],
                ipAddress: $request->getClientIp(),
            ));

            $this->addFlash('success', sprintf('Passwort fuer "%s" wurde neu gesetzt.', $target->getUsername()));
        } catch (IdentityInvariantException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_users_index');
    }

    #[Route('/users/{id}/avatar', name: 'app_users_avatar', methods: ['POST'])]
    public function updateAvatar(string $id, Request $request): Response
    {
        $actor = $this->requireSecurityUser();
        $this->assertValidCsrf('user_avatar_'.$id, $request->request->getString('_token'));

        $target = $this->userRepository->findByIdWithRole($id);
        if ($target === null) {
            $this->addFlash('danger', 'Das ausgewaehlte Benutzerkonto wurde nicht gefunden.');

            return $this->redirectToRoute('app_users_index');
        }

        $actorPerms = $actor->getEffectivePermissions();

        try {
            if (!$actorPerms->isSuperadmin() && $target->getId() !== $actor->getId()) {
                $targetExistingPerms = array_merge($target->getRole()->getPermissions(), $target->getDirectPermissions());
                if (!$this->actorCanGrantAll($actorPerms->canGrant(...), $targetExistingPerms)) {
                    throw new IdentityInvariantException('Sie koennen den Avatar eines Kontos mit weitergehenden Rechten nicht aendern.');
                }
            }

            AccessPolicy::assertCanManageUserAvatar($actorPerms, $target->isSuperadmin());

            if ($request->request->getBoolean('remove')) {
                $this->avatarStorage->delete($target->getAvatarPath());
                $target->setAvatarPath(null, $this->clock->now());
                $this->userRepository->save($target);
                $this->addFlash('success', sprintf('Avatar von "%s" wurde entfernt.', $target->getUsername()));

                return $this->redirectToRoute('app_users_index');
            }

            $file = $request->files->get('avatar');
            if (!$file instanceof UploadedFile) {
                throw new IdentityInvariantException('Bitte waehlen Sie eine Bilddatei (PNG, JPG oder WebP) aus.');
            }

            $relativePath = $this->avatarStorage->store('user', $file, $target->getAvatarPath());
            $target->setAvatarPath($relativePath, $this->clock->now());
            $this->userRepository->save($target);
            $this->addFlash('success', sprintf('Avatar von "%s" wurde aktualisiert.', $target->getUsername()));
        } catch (IdentityInvariantException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_users_index');
    }

    #[Route('/users/{id}/delete', name: 'app_users_delete', methods: ['POST'])]
    public function delete(string $id, Request $request): Response
    {
        $actor = $this->requireSecurityUser();
        $this->assertValidCsrf('user_delete_'.$id, $request->request->getString('_token'));

        $stepUpRedirect = $this->stepUpService->requireOrRedirect($request, $this->generateUrl('app_users_index'));
        if ($stepUpRedirect !== null) {
            return $stepUpRedirect;
        }

        $target = $this->userRepository->findByIdWithRole($id);
        if ($target === null) {
            $this->addFlash('danger', 'Das ausgewaehlte Benutzerkonto wurde nicht gefunden.');

            return $this->redirectToRoute('app_users_index');
        }

        $actorPerms = $actor->getEffectivePermissions();
        $activeSuperadminCount = $this->userRepository->countActiveSuperadmins();

        try {
            if (!$actorPerms->isSuperadmin()) {
                $targetExistingPerms = array_merge($target->getRole()->getPermissions(), $target->getDirectPermissions());
                if (!$this->actorCanGrantAll($actorPerms->canGrant(...), $targetExistingPerms)) {
                    throw new IdentityInvariantException('Sie koennen kein Konto loeschen, das weitergehende Rechte als Ihr eigenes Konto besitzt.');
                }
            }

            AccessPolicy::assertCanDeleteUser(
                actorPermissions: $actorPerms,
                actorUserId: $actor->getId(),
                targetUserId: $target->getId(),
                targetIsSuperadmin: $target->isSuperadmin(),
                targetIsActive: $target->isActive(),
                activeSuperadminCount: $activeSuperadminCount,
            );

            $targetId = $target->getId();
            $username = $target->getUsername();
            $this->avatarStorage->delete($target->getAvatarPath());
            $this->userRepository->remove($target);
            $this->auditLogger->log(new AuditEntry(
                action: 'user.deleted',
                actor: $actor->toAuditActor(),
                targetType: 'user',
                targetId: $targetId,
                context: ['username' => $username],
                ipAddress: $request->getClientIp(),
            ));
            $this->addFlash('success', sprintf('Benutzerkonto "%s" wurde geloescht.', $username));
        } catch (IdentityInvariantException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_users_index');
    }

    /**
     * @param list<string> $rawDirectPermissions
     */
    private function requiresStepUpForSave(
        ?UserEntity $existingUser,
        string $roleId,
        array $rawDirectPermissions,
        bool $isSuperadmin,
        bool $isActive,
    ): bool {
        if ($existingUser === null) {
            return $isSuperadmin || $roleId === PermissionCatalog::ROLE_ADMIN_ID;
        }

        if (
            $existingUser->getRole()->getId() !== $roleId
            || $existingUser->isSuperadmin() !== $isSuperadmin
            || $existingUser->isActive() !== $isActive
        ) {
            return true;
        }

        $existingDirect = $existingUser->getDirectPermissions();
        $newDirect = PermissionCatalog::filterValid($rawDirectPermissions, allowWildcard: false);
        sort($existingDirect);
        sort($newDirect);

        return $existingDirect !== $newDirect;
    }

    /**
     * @param callable(string): bool $canGrant
     * @param list<string>           $permissions
     */
    private function actorCanGrantAll(callable $canGrant, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (!$canGrant($permission)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<mixed> $raw
     *
     * @return list<string>
     */
    private function extractStringList(array $raw): array
    {
        $result = [];
        foreach ($raw as $item) {
            if (is_string($item) && trim($item) !== '') {
                $result[] = trim($item);
            }
        }

        return $result;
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
