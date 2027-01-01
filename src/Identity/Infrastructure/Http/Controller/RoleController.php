<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Http\Controller;

use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Identity\Domain\AccessPolicy;
use App\Identity\Domain\IdentityInvariantException;
use App\Identity\Domain\PermissionCatalog;
use App\Identity\Domain\RoleId;
use App\Identity\Infrastructure\Avatar\AvatarStorageService;
use App\Identity\Infrastructure\Persistence\Entity\RoleEntity;
use App\Identity\Infrastructure\Persistence\Repository\RoleRepository;
use App\Identity\Infrastructure\Security\SecurityUser;
use App\Identity\Infrastructure\Security\StepUpService;
use App\SharedKernel\Domain\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(PermissionCatalog::SYSTEM_ROLES_MANAGE)]
final class RoleController extends AbstractController
{
    public function __construct(
        private readonly RoleRepository $roleRepository,
        private readonly AvatarStorageService $avatarStorage,
        private readonly StepUpService $stepUpService,
        private readonly ClockInterface $clock,
        private readonly AuditLoggerInterface $auditLogger,
    ) {
    }

    #[Route('/roles', name: 'app_roles_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $actor = $this->requireSecurityUser();
        $actorPerms = $actor->getEffectivePermissions();

        $rows = $this->roleRepository->findAllWithUserCounts();
        $roleRows = [];

        foreach ($rows as $row) {
            $role = $row['role'];
            $userCount = $row['userCount'];

            $roleRows[] = [
                'role' => $role,
                'userCount' => $userCount,
                'canEdit' => AccessPolicy::canEditRole($actorPerms, $role->getId(), $role->getPermissions()),
                'canDelete' => AccessPolicy::canDeleteRole(
                    $actorPerms,
                    $role->getId(),
                    $role->isSystem(),
                    $userCount,
                    $role->getPermissions(),
                ),
                'hasWildcard' => in_array(PermissionCatalog::WILDCARD, $role->getPermissions(), true),
                'permissionsCsv' => implode(',', $role->getPermissions()),
            ];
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

        return $this->render('identity/roles.html.twig', [
            'role_rows' => $roleRows,
            'grantable_permission_groups' => $grantablePermissionGroups,
            'actor_is_superadmin' => $actorPerms->isSuperadmin(),
            'step_up_active' => $this->stepUpService->isVerified($request),
        ]);
    }

    #[Route('/roles/save', name: 'app_roles_save', methods: ['POST'])]
    public function save(Request $request): Response
    {
        $actor = $this->requireSecurityUser();
        $this->assertValidCsrf('role_save', $request->request->getString('_token'));

        $actorPerms = $actor->getEffectivePermissions();
        $id = trim($request->request->getString('id'));
        $name = trim($request->request->getString('name'));
        $description = trim($request->request->getString('description'));
        $rawPermissions = $this->extractStringList($request->request->all('permissions'));

        $existingRole = $id !== '' ? $this->roleRepository->findById($id) : null;
        if ($id !== '' && $existingRole === null) {
            $this->addFlash('danger', 'Die ausgewaehlte Rolle wurde nicht gefunden.');

            return $this->redirectToRoute('app_roles_index');
        }

        if ($existingRole !== null) {
            $stepUpRedirect = $this->stepUpService->requireOrRedirect($request, $this->generateUrl('app_roles_index'));
            if ($stepUpRedirect !== null) {
                return $stepUpRedirect;
            }
        }

        try {
            if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
                throw new IdentityInvariantException('Der Rollenname muss zwischen 1 und 100 Zeichen lang sein.');
            }

            if (mb_strlen($description, 'UTF-8') > 255) {
                throw new IdentityInvariantException('Die Beschreibung darf maximal 255 Zeichen lang sein.');
            }

            if ($this->roleRepository->existsByName($name, $existingRole?->getId())) {
                throw new IdentityInvariantException('Eine Rolle mit diesem Namen existiert bereits.');
            }

            // Preserve wildcard on role_admin if Superadmin edits it without clearing wildcard flag.
            if (
                $existingRole !== null
                && $existingRole->getId() === PermissionCatalog::ROLE_ADMIN_ID
                && $actorPerms->isSuperadmin()
                && $request->request->getBoolean('grant_wildcard')
                && !in_array(PermissionCatalog::WILDCARD, $rawPermissions, true)
            ) {
                $rawPermissions[] = PermissionCatalog::WILDCARD;
            }

            AccessPolicy::assertCanSaveRole(
                actorPermissions: $actorPerms,
                existingRoleId: $existingRole?->getId(),
                existingRolePermissions: $existingRole?->getPermissions() ?? [],
                newPermissions: $rawPermissions,
            );

            $cleanPermissions = PermissionCatalog::filterValid($rawPermissions, allowWildcard: $actorPerms->isSuperadmin());
            $now = $this->clock->now();
            $normalizedDescription = $description !== '' ? $description : null;

            if ($existingRole === null) {
                $roleId = RoleId::generateFromHex(bin2hex(random_bytes(4)));
                $roleEntity = new RoleEntity(
                    id: $roleId->value,
                    name: $name,
                    description: $normalizedDescription,
                    permissions: $cleanPermissions,
                    isSystem: false,
                    now: $now,
                );
                $this->roleRepository->save($roleEntity);
                $this->auditLogger->log(new AuditEntry(
                    action: 'role.created',
                    actor: $actor->toAuditActor(),
                    targetType: 'role',
                    targetId: $roleEntity->getId(),
                    context: [
                        'name' => $roleEntity->getName(),
                        'permissions_count' => count($cleanPermissions),
                    ],
                    ipAddress: $request->getClientIp(),
                ));
                $this->addFlash('success', sprintf('Rolle "%s" wurde erstellt.', $roleEntity->getName()));
            } else {
                $existingRole->updateDetails($name, $normalizedDescription, $cleanPermissions, $now);
                $this->roleRepository->save($existingRole);
                $this->auditLogger->log(new AuditEntry(
                    action: 'role.updated',
                    actor: $actor->toAuditActor(),
                    targetType: 'role',
                    targetId: $existingRole->getId(),
                    context: [
                        'name' => $existingRole->getName(),
                        'permissions_count' => count($cleanPermissions),
                    ],
                    ipAddress: $request->getClientIp(),
                ));
                $this->addFlash('success', sprintf('Rolle "%s" wurde aktualisiert.', $existingRole->getName()));
            }
        } catch (IdentityInvariantException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_roles_index');
    }

    #[Route('/roles/{id}/avatar', name: 'app_roles_avatar', methods: ['POST'])]
    public function updateAvatar(string $id, Request $request): Response
    {
        $actor = $this->requireSecurityUser();
        $this->assertValidCsrf('role_avatar_'.$id, $request->request->getString('_token'));

        $role = $this->roleRepository->findById($id);
        if ($role === null) {
            $this->addFlash('danger', 'Die ausgewaehlte Rolle wurde nicht gefunden.');

            return $this->redirectToRoute('app_roles_index');
        }

        try {
            AccessPolicy::assertCanSaveRole(
                actorPermissions: $actor->getEffectivePermissions(),
                existingRoleId: $role->getId(),
                existingRolePermissions: $role->getPermissions(),
                newPermissions: $role->getPermissions(),
            );

            if ($request->request->getBoolean('remove')) {
                $this->avatarStorage->delete($role->getAvatarPath());
                $role->setAvatarPath(null, $this->clock->now());
                $this->roleRepository->save($role);
                $this->addFlash('success', sprintf('Symbol der Rolle "%s" wurde entfernt.', $role->getName()));

                return $this->redirectToRoute('app_roles_index');
            }

            $file = $request->files->get('avatar');
            if (!$file instanceof UploadedFile) {
                throw new IdentityInvariantException('Bitte waehlen Sie eine Bilddatei (PNG, JPG oder WebP) aus.');
            }

            $relativePath = $this->avatarStorage->store('role', $file, $role->getAvatarPath());
            $role->setAvatarPath($relativePath, $this->clock->now());
            $this->roleRepository->save($role);
            $this->addFlash('success', sprintf('Symbol der Rolle "%s" wurde aktualisiert.', $role->getName()));
        } catch (IdentityInvariantException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_roles_index');
    }

    #[Route('/roles/{id}/delete', name: 'app_roles_delete', methods: ['POST'])]
    public function delete(string $id, Request $request): Response
    {
        $actor = $this->requireSecurityUser();
        $this->assertValidCsrf('role_delete_'.$id, $request->request->getString('_token'));

        $stepUpRedirect = $this->stepUpService->requireOrRedirect($request, $this->generateUrl('app_roles_index'));
        if ($stepUpRedirect !== null) {
            return $stepUpRedirect;
        }

        $role = $this->roleRepository->findById($id);
        if ($role === null) {
            $this->addFlash('danger', 'Die ausgewaehlte Rolle wurde nicht gefunden.');

            return $this->redirectToRoute('app_roles_index');
        }

        try {
            $assignedUserCount = $this->roleRepository->countAssignedUsers($role->getId());
            AccessPolicy::assertCanDeleteRole(
                actorPermissions: $actor->getEffectivePermissions(),
                roleId: $role->getId(),
                isSystem: $role->isSystem(),
                assignedUserCount: $assignedUserCount,
                rolePermissions: $role->getPermissions(),
            );

            $roleId = $role->getId();
            $roleName = $role->getName();
            $this->avatarStorage->delete($role->getAvatarPath());
            $this->roleRepository->remove($role);
            $this->auditLogger->log(new AuditEntry(
                action: 'role.deleted',
                actor: $actor->toAuditActor(),
                targetType: 'role',
                targetId: $roleId,
                context: ['name' => $roleName],
                ipAddress: $request->getClientIp(),
            ));
            $this->addFlash('success', sprintf('Rolle "%s" wurde geloescht.', $roleName));
        } catch (IdentityInvariantException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_roles_index');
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
