<?php

declare(strict_types=1);

namespace App\Modules\Permit\Application\UseCases\TogglePermitSuspension;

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

/**
 * Action zum Sperren oder Entsperren einer aktiven Genehmigung (VSA CQRS).
 */
#[Route('POST', '/suspend_permit')]
#[Route('POST', '/unsuspend_permit')]
#[RequiresAuth]
final readonly class TogglePermitSuspensionAction implements ActionInterface, RequiresPermissionInterface
{
    public function __construct(
        private AuditLoggerInterface $auditLogger,
        private SessionManager $sessionManager,
        private TogglePermitSuspensionHandler $toggleHandler,
    ) {
    }

    #[Override]
    public function getRequiredPermission(): string
    {
        return 'permits.suspend';
    }

    /**
     * Setzt den Sperrstatus (Suspension) einer Genehmigung.
     */
    #[Override]
    public function execute(ServerRequest $request): ResponseInterface
    {
        try {
            $dto = PermitToggleSuspensionRequest::fromArray($request->post);
        } catch (ValidationException $validationException) {
            $this->sessionManager->addFlash('error', $validationException->getMessage());

            return new RedirectResponse('admin');
        }

        try {
            $command = new TogglePermitSuspensionCommand($dto->code, $dto->isSuspended, $dto->reason);
            $this->toggleHandler->handle($command);

            $actionStr = $dto->isSuspended ? 'gesperrt' : 'freigegeben';
            $msg = 'Genehmigung wurde ' . $actionStr . '.';

            $this->auditLogger->log('PERMIT_SUSPENSION', "Genehmigung '{$dto->code}' wurde {$actionStr}. Grund: {$dto->reason}");
            $this->sessionManager->addFlash('success', $msg);
        } catch (DomainException $domainException) {
            $this->sessionManager->addFlash('error', 'Fehler: ' . $domainException->getMessage());
        }

        return new RedirectResponse('admin');
    }
}
