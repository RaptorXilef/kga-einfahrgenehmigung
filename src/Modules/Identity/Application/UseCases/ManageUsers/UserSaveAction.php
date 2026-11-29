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
use App\Contracts\System\ImageStorageInterface;
use DomainException;
use Override;

#[Route('POST', '/save_user')]
#[RequiresAuth]
final readonly class UserSaveAction implements ActionInterface, RequiresPermissionInterface
{
    public function __construct(
        private AuditLoggerInterface $auditLogger,
        private ImageStorageInterface $imageStorage,
        private SessionManager $sessionManager,
        private CreateUserHandler $createHandler,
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
            $dto = UserSaveRequest::fromArray($request->post, $request->files);
        } catch (ValidationException $validationException) {
            $this->sessionManager->addFlash('error', $validationException->getMessage());

            return new RedirectResponse('users');
        }

        try {
            $result = $this->createHandler->handle(new CreateUserCommand(
                $dto->username,
                $dto->password,
                $dto->group,
            ));

            if ($dto->avatar !== null) {
                $this->imageStorage->uploadImage('user', $result->userId, $dto->avatar);
            }

            $this->auditLogger->log('USER_CREATE', "Neues Benutzerkonto '{$dto->username}' (ID: {$result->userId}, Rolle: {$result->roleName}) erstellt.");
            $this->sessionManager->addFlash('success', "Benutzer '{$dto->username}' erfolgreich erstellt.");

            return new RedirectResponse('users');
        } catch (DomainException $domainException) {
            $this->sessionManager->addFlash('error', $domainException->getMessage());

            return new RedirectResponse('users');
        }
    }
}
