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
use App\Contracts\System\AuditLoggerInterface;
use App\Contracts\System\ImageStorageInterface;
use Override;

#[Route('POST', '/upload_role_image')]
#[RequiresAuth]
final readonly class RoleUploadImageAction implements ActionInterface, RequiresPermissionInterface
{
    public function __construct(
        private AuditLoggerInterface $auditLogger,
        private ImageStorageInterface $imageStorage,
        private SessionManager $sessionManager,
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
            $dto = UploadRoleImageRequest::fromRequest($request->post, $request->files);
        } catch (ValidationException $validationException) {
            $this->sessionManager->addFlash('error', $validationException->getMessage());

            return new RedirectResponse('users');
        }

        if ($this->imageStorage->uploadImage('role', $dto->roleId, $dto->file)) {
            $this->auditLogger->log('ROLE_ICON_UPLOAD', "Neues Icon für Rolle '{$dto->roleId}' hochgeladen.");
            $this->sessionManager->addFlash('success', 'Rollen-Icon aktualisiert.');
        } else {
            $this->sessionManager->addFlash('error', 'Fehler beim Verarbeiten des Bildes.');
        }

        return new RedirectResponse('users');
    }
}
