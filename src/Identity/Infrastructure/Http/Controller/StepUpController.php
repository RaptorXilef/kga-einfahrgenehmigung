<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Http\Controller;

use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Identity\Domain\SafeRedirectPath;
use App\Identity\Infrastructure\Security\SecurityUser;
use App\Identity\Infrastructure\Security\StepUpService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

final class StepUpController extends AbstractController
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly StepUpService $stepUpService,
        private readonly AuditLoggerInterface $auditLogger,
        #[Autowire(service: 'limiter.step_up')]
        private readonly RateLimiterFactoryInterface $stepUpLimiter,
    ) {
    }

    #[Route('/account/step-up', name: 'app_account_step_up', methods: ['GET', 'POST'])]
    public function verify(Request $request): Response
    {
        $securityUser = $this->getUser();
        if (!$securityUser instanceof SecurityUser) {
            return $this->redirectToRoute('app_login');
        }

        $rawReturnTo = $request->isMethod('POST')
            ? $request->request->getString('return_to')
            : $request->query->getString('return_to');
        $safeReturnTo = SafeRedirectPath::sanitize($rawReturnTo, '/dashboard');

        $errorMessage = null;
        $statusCode = Response::HTTP_OK;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('account_step_up', $request->request->getString('_token'))) {
                throw new AccessDeniedHttpException('Ungueltiges Sicherheits-Token (CSRF).');
            }

            $limiterKey = ($request->getClientIp() ?? 'unknown').'|'.$securityUser->getId();
            $limiter = $this->stepUpLimiter->create($limiterKey);
            if (!$limiter->consume(1)->isAccepted()) {
                return $this->render('identity/step_up.html.twig', [
                    'return_to' => $safeReturnTo,
                    'step_up_active' => $this->stepUpService->isVerified($request),
                    'has_passkeys' => $securityUser->getPasskeyCount() > 0,
                    'error_message' => 'Zu viele fehlgeschlagene Bestaetigungsversuche. Bitte warten Sie einige Minuten.',
                ], new Response(status: Response::HTTP_TOO_MANY_REQUESTS));
            }

            $password = $request->request->getString('password');
            if ($this->passwordHasher->isPasswordValid($securityUser, $password)) {
                $limiter->reset();
                $this->stepUpService->markVerified($request);
                $this->auditLogger->log(new AuditEntry(
                    action: 'auth.step_up.success',
                    actor: $securityUser->toAuditActor(),
                    targetType: 'user',
                    targetId: $securityUser->getId(),
                    context: ['method' => 'password'],
                    ipAddress: $request->getClientIp(),
                ));
                $this->addFlash('success', 'Identitaet bestaetigt. Sie koennen die geschuetzte Aktion jetzt ausfuehren.');

                return new RedirectResponse($safeReturnTo);
            }

            $this->auditLogger->log(new AuditEntry(
                action: 'auth.step_up.failed',
                actor: $securityUser->toAuditActor(),
                targetType: 'user',
                targetId: $securityUser->getId(),
                context: ['method' => 'password'],
                ipAddress: $request->getClientIp(),
            ));

            $errorMessage = 'Das eingegebene Passwort ist nicht korrekt.';
            $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
        }

        return $this->render('identity/step_up.html.twig', [
            'return_to' => $safeReturnTo,
            'step_up_active' => $this->stepUpService->isVerified($request),
            'has_passkeys' => $securityUser->getPasskeyCount() > 0,
            'error_message' => $errorMessage,
        ], new Response(status: $statusCode));
    }
}
