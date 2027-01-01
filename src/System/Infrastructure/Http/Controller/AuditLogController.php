<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Http\Controller;

use App\Contracts\Audit\AuditActorType;
use App\System\Domain\AuditLogFilter;
use App\System\Domain\AuditVisibilityPolicy;
use App\System\Infrastructure\Persistence\Repository\AuditLogRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('system.audit.view')]
final class AuditLogController extends AbstractController
{
    public function __construct(
        private readonly AuditLogRepository $auditLogRepository,
        #[Autowire(param: 'app.timezone')]
        private readonly string $appTimezone = 'Europe/Berlin',
    ) {
    }

    #[Route('/system/audit-log', name: 'app_system_audit_log', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $viewerIsSuperadmin = $this->isGranted('SUPERADMIN');
        $hasSuperadminPermission = $this->isGranted('system.audit.view_superadmin');

        $canViewSuperadmin = AuditVisibilityPolicy::canViewSuperadminEvents(
            $viewerIsSuperadmin,
            $hasSuperadminPermission,
        );
        $includeSuperadmin = AuditVisibilityPolicy::resolveIncludeSuperadmin(
            $request->query->getBoolean('include_superadmin'),
            $viewerIsSuperadmin,
            $hasSuperadminPermission,
        );

        $requestedPage = max(1, $request->query->getInt('page', 1));
        $filter = AuditLogFilter::fromQuery(
            action: $request->query->getString('action'),
            actorType: $request->query->getString('actor_type'),
            actorRoleId: $request->query->getString('actor_role_id'),
            dateFrom: $request->query->getString('date_from'),
            dateTo: $request->query->getString('date_to'),
            search: $request->query->getString('q'),
            includeSuperadmin: $includeSuperadmin,
            page: $requestedPage,
        );

        $result = $this->auditLogRepository->findPaginated($filter);
        $total = $result['total'];
        $totalPages = max(1, (int) ceil($total / $filter->perPage));
        $currentPage = min($filter->page, $totalPages);

        $availableRoles = $this->auditLogRepository->findDistinctRoles($includeSuperadmin);
        $availableActions = $this->auditLogRepository->findDistinctActions($includeSuperadmin);

        $actorTypes = array_values(array_filter(
            AuditActorType::cases(),
            static fn (AuditActorType $type): bool => $canViewSuperadmin || $type !== AuditActorType::SUPERADMIN,
        ));

        return $this->render('system/audit_log.html.twig', [
            'entries' => $result['items'],
            'total_entries' => $total,
            'current_page' => $currentPage,
            'total_pages' => $totalPages,
            'filter' => $filter,
            'available_roles' => $availableRoles,
            'available_actions' => $availableActions,
            'actor_types' => $actorTypes,
            'can_view_superadmin' => $canViewSuperadmin,
            'include_superadmin' => $includeSuperadmin,
            'app_timezone' => $this->appTimezone,
        ]);
    }
}
