<?php

declare(strict_types=1);

namespace App\Modules\System\Application\UseCases\Maintenance;

use App\Application\Attribute\RequiresAuth;
use App\Application\Attribute\Route;
use App\Application\Contracts\ActionInterface;
use App\Application\Contracts\RequiresPermissionInterface;
use App\Application\Contracts\ResponseInterface;
use App\Application\Http\ServerRequest;
use App\Application\Response\RedirectResponse;
use App\Application\Session\SessionManager;
use App\Contracts\Maintenance\UpdateMigrationServiceInterface;
use App\Contracts\System\AuditLoggerInterface;
use Override;
use Throwable;

#[Route('POST', '/run_update_migrations')]
#[RequiresAuth]
final readonly class RunUpdateMigrationsAction implements ActionInterface, RequiresPermissionInterface
{
    public function __construct(
        private AuditLoggerInterface $auditLogger,
        private SessionManager $sessionManager,
        private UpdateMigrationServiceInterface $migrationService,
    ) {
    }

    #[Override]
    public function getRequiredPermission(): string
    {
        return 'system.update.execute';
    }

    #[Override]
    public function execute(ServerRequest $request): ResponseInterface
    {
        try {
            $executed = $this->migrationService->runAllPending();

            if ($executed === []) {
                $this->sessionManager->addFlash('info', 'Hinweis: Es gab keine neuen Datenbank-Skripte auszuführen.');
            } else {
                $this->auditLogger->log('SYSTEM_DB_MIGRATION', 'Datenbank-Migrationsskripte ausgeführt: ' . \implode(', ', $executed));
                $this->sessionManager->addFlash('success', 'Erfolg: Folgende Datenbank-Skripte wurden ausgeführt: ' . \implode(', ', $executed));
            }

            return new RedirectResponse('admin');
        } catch (Throwable $throwable) {
            \error_log('Manual Update Migration Error: ' . $throwable->getMessage() . "\n" . $throwable->getTraceAsString());
            $this->sessionManager->addFlash('error', 'Fehler bei der Ausführung: ' . $throwable->getMessage());

            return new RedirectResponse('admin');
        }
    }
}
