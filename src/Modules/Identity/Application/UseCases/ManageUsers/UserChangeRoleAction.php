<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\UseCases\ManageUsers;

use App\Application\Attribute\RequiresAuth;
use App\Application\Attribute\Route;
use App\Application\Contracts\ActionInterface;
use App\Application\Contracts\RequiresPermissionInterface;
use App\Application\Contracts\ResponseInterface;
use App\Application\Exception\ValidationException;
use App\Application\Http\ServerRequest;
use App\Application\Response\RedirectResponse;
use App\Application\Session\SessionManager;
use App\Contracts\System\AuditLoggerInterface;
use DomainException;
use Override;

#[Route('POST', '/change_user_role')]
#[RequiresAuth]
final readonly class UserChangeRoleAction implements ActionInterface, RequiresPermissionInterface
{
    public function __construct(
        private AuditLoggerInterface $auditLogger,
        private SessionManager $sessionManager,
        private ChangeUserRoleHandler $changeRoleHandler,
    ) {
    }

    #[Override]
    public function getRequiredPermission(): string
    {
        return 'system.users.manage';
    }

    #[Override]
    public function execute(ServerRequest $request): ResponseInterface
    {
        try {
            $dto = ChangeUserRoleRequest::fromArray($request->post);
        } catch (ValidationException $validationException) {
            $this->sessionManager->addFlash('error', $validationException->getMessage());

            return new RedirectResponse('users');
        }

        try {
            $result = $this->changeRoleHandler->handle(new ChangeUserRoleCommand($dto->userId, $dto->roleId));

            $this->auditLogger->log(
                'USER_CHANGE_ROLE',
                "Rolle von Benutzer '{$result->username}' (ID: {$dto->userId}) geändert: Von '{$result->oldRoleName}' auf '{$result->newRoleName}'.",
            );

            $this->sessionManager->addFlash('success', "Rolle für '{$result->username}' geändert.");

            return new RedirectResponse('users');
        } catch (DomainException $domainException) {
            $this->sessionManager->addFlash('error', $domainException->getMessage());

            return new RedirectResponse('users');
        }
    }
}
