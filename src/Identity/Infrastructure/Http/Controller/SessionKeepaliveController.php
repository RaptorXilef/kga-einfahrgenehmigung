<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Http\Controller;

use App\Identity\Infrastructure\Security\SecurityUser;
use App\Identity\Infrastructure\Security\SessionIntegritySubscriber;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SessionKeepaliveController extends AbstractController
{
    public function __construct(
        private readonly SessionIntegritySubscriber $sessionIntegrity,
    ) {
    }

    #[Route('/api/session/keepalive', name: 'app_api_session_keepalive', methods: ['POST'])]
    public function keepalive(Request $request): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof SecurityUser) {
            return new JsonResponse([
                'error' => 'session_expired',
                'message' => 'Keine aktive Sitzung vorhanden.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if ($this->sessionIntegrity->isMfaPending($request, $user)) {
            return new JsonResponse([
                'error' => 'mfa_required',
                'message' => 'Bitte schliessen Sie zunaechst die Zwei-Faktor-Anmeldung ab.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $csrfToken = trim((string) $request->headers->get('X-CSRF-Token', ''));
        if ($csrfToken === '') {
            $csrfToken = $request->request->getString('_token');
        }

        if (!$this->isCsrfTokenValid('session_keepalive', $csrfToken)) {
            return new JsonResponse([
                'error' => 'invalid_csrf',
                'message' => 'Ungueltiges Sicherheits-Token (CSRF).',
            ], Response::HTTP_FORBIDDEN);
        }

        $nowTs = $this->sessionIntegrity->touchActivity($request);
        $expiresAtMs = $this->sessionIntegrity->getIdleExpiresAtMs($request);

        return new JsonResponse([
            'ok' => true,
            'serverNowMs' => $nowTs * 1000,
            'expiresAtMs' => $expiresAtMs,
        ]);
    }
}
