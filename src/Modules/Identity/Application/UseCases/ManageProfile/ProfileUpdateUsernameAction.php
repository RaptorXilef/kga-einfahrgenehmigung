<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\UseCases\ManageProfile;

use App\Application\Attribute\RequiresAuth;
use App\Application\Attribute\Route;
use App\Application\Contracts\ActionInterface;
use App\Application\Contracts\ResponseInterface;
use App\Application\Exception\ValidationException;
use App\Application\Http\ServerRequest;
use App\Application\Response\RedirectResponse;
use App\Application\Session\SessionManager;
use App\Contracts\Security\AuthorizationInterface;
use App\Contracts\System\AuditLoggerInterface;
use App\Modules\Identity\Application\UseCases\ManageUsers\RenameUserCommand;
use App\Modules\Identity\Application\UseCases\ManageUsers\RenameUserHandler;
use DomainException;
use Override;

#[Route('POST', '/change_own_username')]
#[RequiresAuth]
final readonly class ProfileUpdateUsernameAction implements ActionInterface
{
    public function __construct(
        private AuditLoggerInterface $auditLogger,
        private AuthorizationInterface $auth,
        private SessionManager $sessionManager,
        private RenameUserHandler $renameHandler,
    ) {
    }

    #[Override]
    public function execute(ServerRequest $request): ResponseInterface
    {
        $userId = $this->auth->getUserId();

        if (\str_starts_with($userId, 'sys_')) {
            $this->sessionManager->addFlash('error', 'System-Accounts können nicht bearbeitet werden.');

            return new RedirectResponse('admin');
        }

        try {
            $dto = ProfileUpdateUsernameRequest::fromArray($request->post);
        } catch (ValidationException $validationException) {
            $this->sessionManager->addFlash('error', $validationException->getMessage());

            return new RedirectResponse('profile');
        }

        try {
            $oldName = $this->renameHandler->handle(new RenameUserCommand($userId, $dto->newUsername));

            $this->sessionManager->updateAdminUsername($dto->newUsername);
            $this->auditLogger->log('PROFILE_USERNAME_CHANGE', "Eigenes Login/Anzeigename geändert (von '{$oldName}' zu '{$dto->newUsername}').");
            $this->sessionManager->addFlash('success', 'Erfolg: Ihr Anzeigename wurde aktualisiert.');

            return new RedirectResponse('profile');
        } catch (DomainException $domainException) {
            $this->sessionManager->addFlash('error', $domainException->getMessage());

            return new RedirectResponse('profile');
        }
    }
}
