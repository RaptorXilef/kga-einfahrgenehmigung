<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Http\Controller;

use App\Contracts\Permit\PermitDashboardStatsProviderInterface;
use App\Identity\Domain\PermissionCatalog;
use App\Identity\Infrastructure\Persistence\Repository\RoleRepository;
use App\Identity\Infrastructure\Persistence\Repository\UserRepository;
use App\Identity\Infrastructure\Security\SecurityUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly RoleRepository $roleRepository,
        private readonly PermitDashboardStatsProviderInterface $permitDashboardStatsProvider,
    ) {
    }

    #[Route('/dashboard', name: 'app_dashboard', methods: ['GET'])]
    public function __invoke(): Response
    {
        $user = $this->getUser();
        if (!$user instanceof SecurityUser) {
            return $this->redirectToRoute('app_login');
        }

        $canManageUsers = $this->isGranted(PermissionCatalog::SYSTEM_USERS_MANAGE);
        $canManageRoles = $this->isGranted(PermissionCatalog::SYSTEM_ROLES_MANAGE);
        $canViewPermits = $this->isGranted(PermissionCatalog::PERMITS_VIEW);
        $canCreatePermits = $this->isGranted(PermissionCatalog::PERMITS_CREATE);
        $permitStats = $canViewPermits ? $this->permitDashboardStatsProvider->getSummary() : null;

        return $this->render('identity/dashboard.html.twig', [
            'current_user' => $user,
            'can_view_permits' => $canViewPermits,
            'can_create_permits' => $canCreatePermits,
            'permit_stats' => $permitStats,
            'stats' => [
                'users_total' => $canManageUsers ? $this->userRepository->countAll() : null,
                'users_active' => $canManageUsers ? $this->userRepository->countActive() : null,
                'roles_total' => $canManageRoles ? $this->roleRepository->countAll() : null,
                'effective_permission_count' => count($user->getEffectivePermissions()->allKeys()),
            ],
        ]);
    }
}
