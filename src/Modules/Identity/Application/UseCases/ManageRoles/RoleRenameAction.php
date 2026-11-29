<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\UseCases\ManageRoles;

use App\Application\Attribute\RequiresAuth;
use App\Application\Attribute\Route;
use App\Application\Contracts\ActionInterface;
use App\Application\Contracts\RequiresPermissionInterface;
use App\Application\Contracts\ResponseInterface;
use App\Application\Exception\ValidationException;
use App\Application\Http\ServerRequest;
use App\Application\Response\RedirectResponse;
use App\Application\Session\SessionManager;
use App\Contracts\Security\AuthorizationInterface;
use App\Contracts\System\AuditLoggerInterface;
use DomainException;
use Override;

#[Route('POST', '/rename_role')]
#[RequiresAuth]
final readonly class RoleRenameAction implements ActionInterface, RequiresPermissionInterface
{
    public function __construct(
        private SessionManager $sessionManager,
        private AuditLoggerInterface $auditLogger,
        private RenameRoleHandler $renameHandler,
        private AuthorizationInterface $auth,
    ) {
    }

    #[Override]
    public function getRequiredPermission(): string
    {
        return 'system.roles.manage';
    }

    #[Override]
    public function execute(ServerRequest $request): ResponseInterface
    {
        try {
            $dto = RoleRenameRequest::fromArray($request->post);
        } catch (ValidationException $validationException) {
            $this->sessionManager->addFlash('error', $validationException->getMessage());

            return new RedirectResponse('users');
        }

        try {
            $oldName = $this->renameHandler->handle(new RenameRoleCommand($dto->roleId, $dto->newRoleName));

            if ($this->auth->getRole() === $dto->roleId) {
                $this->auth->refreshSessionPermissions($dto->roleId);
            }

            $this->auditLogger->log('ROLE_RENAME', "Rolle '{$oldName}' wurde umbenannt in '{$dto->newRoleName}'.");
            $this->sessionManager->addFlash('success', "Rolle wurde in '{$dto->newRoleName}' umbenannt.");

            return new RedirectResponse('users');
        } catch (DomainException $domainException) {
            $this->sessionManager->addFlash('error', $domainException->getMessage());

            return new RedirectResponse('users');
        }
    }
}
