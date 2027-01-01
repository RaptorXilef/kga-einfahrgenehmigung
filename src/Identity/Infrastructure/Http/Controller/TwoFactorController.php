<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Http\Controller;

use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Contracts\Crypto\SecretEncryptorInterface;
use App\Identity\Domain\MfaPolicy;
use App\Identity\Domain\RecoveryCodeService;
use App\Identity\Domain\TotpGenerator;
use App\Identity\Infrastructure\Persistence\Repository\UserRepository;
use App\Identity\Infrastructure\Security\SecurityUser;
use App\Identity\Infrastructure\Security\SessionIntegritySubscriber;
use App\SharedKernel\Domain\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

final class TwoFactorController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly SecretEncryptorInterface $encryptor,
        private readonly SessionIntegritySubscriber $sessionIntegrity,
        private readonly ClockInterface $clock,
        private readonly AuditLoggerInterface $auditLogger,
        #[Autowire(service: 'limiter.mfa_totp')]
        private readonly RateLimiterFactoryInterface $mfaTotpLimiter,
    ) {
    }

    #[Route('/login/2fa', name: 'app_login_2fa', methods: ['GET', 'POST'])]
    public function challenge(Request $request): Response
    {
        $securityUser = $this->getUser();
        if (!$securityUser instanceof SecurityUser) {
            return $this->redirectToRoute('app_login');
        }

        if (!$this->sessionIntegrity->isMfaPending($request, $securityUser)) {
            return $this->redirectToRoute('app_dashboard');
        }

        $errorMessage = null;
        $statusCode = Response::HTTP_OK;
        $showRecoverySection = false;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('login_2fa', $request->request->getString('_token'))) {
                throw new AccessDeniedHttpException('Ungueltiges Sicherheits-Token (CSRF).');
            }

            $limiterKey = ($request->getClientIp() ?? 'unknown').'|'.$securityUser->getId();
            $limiter = $this->mfaTotpLimiter->create($limiterKey);
            if (!$limiter->consume(1)->isAccepted()) {
                return $this->render('identity/two_factor.html.twig', [
                    'error_message' => 'Zu viele fehlgeschlagene Versuche. Bitte warten Sie einige Minuten und versuchen Sie es erneut.',
                    'show_recovery_section' => $request->request->getString('recovery_code') !== '',
                    'has_totp' => $securityUser->hasTotpEnabled(),
                    'has_passkeys' => $securityUser->getPasskeyCount() > 0,
                ], new Response(status: Response::HTTP_TOO_MANY_REQUESTS));
            }

            $userEntity = $this->userRepository->findByIdWithRole($securityUser->getId());
            if ($userEntity === null || !$userEntity->hasTotpEnabled()) {
                return $this->redirectToRoute('app_login');
            }

            $recoveryInput = trim($request->request->getString('recovery_code'));
            $totpInput = trim($request->request->getString('code'));

            if ($recoveryInput !== '') {
                $showRecoverySection = true;
                $remainingHashes = RecoveryCodeService::verifyAndConsume(
                    $recoveryInput,
                    $userEntity->getRecoveryCodesJson() ?? [],
                );

                if ($remainingHashes !== null) {
                    $userEntity->replaceRecoveryCodes($remainingHashes, $this->clock->now());
                    $this->userRepository->save($userEntity);

                    $this->completeMfaLogin($request);
                    $limiter->reset();

                    $remainingCount = count($remainingHashes);
                    $this->auditLogger->log(new AuditEntry(
                        action: 'auth.2fa.recovery_used',
                        actor: $securityUser->toAuditActor(),
                        targetType: 'user',
                        targetId: $securityUser->getId(),
                        context: [
                            'remaining_codes' => $remainingCount,
                        ],
                        ipAddress: $request->getClientIp(),
                    ));

                    if ($remainingCount === 0) {
                        $this->addFlash(
                            'warning',
                            'Notfall-Code akzeptiert. Sie haben keine weiteren Notfall-Codes mehr - bitte erzeugen Sie unter Sicherheit & 2FA neue Codes.',
                        );
                    } else {
                        $this->addFlash(
                            'warning',
                            sprintf('Notfall-Code akzeptiert. Verbleibende Notfall-Codes: %d.', $remainingCount),
                        );
                    }

                    return $this->redirectAfterMfa($securityUser);
                }

                $this->auditLogger->log(new AuditEntry(
                    action: 'auth.2fa.failed',
                    actor: $securityUser->toAuditActor(),
                    targetType: 'user',
                    targetId: $securityUser->getId(),
                    context: ['method' => 'recovery_code'],
                    ipAddress: $request->getClientIp(),
                ));

                $errorMessage = 'Der eingegebene Notfall-Code ist ungueltig oder wurde bereits verwendet.';
                $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
            } else {
                $encryptedSecret = $userEntity->getTotpSecretEncrypted();
                if ($encryptedSecret === null) {
                    return $this->redirectToRoute('app_login');
                }

                $plainSecret = $this->encryptor->decrypt($encryptedSecret);
                $matchedSlice = TotpGenerator::verifyCode(
                    $plainSecret,
                    $totpInput,
                    $this->clock->now()->getTimestamp(),
                    $userEntity->getTotpLastUsedSlice(),
                );

                if ($matchedSlice !== null) {
                    $userEntity->markTotpSliceUsed($matchedSlice, $this->clock->now());
                    $this->userRepository->save($userEntity);

                    $this->completeMfaLogin($request);
                    $limiter->reset();

                    $this->auditLogger->log(new AuditEntry(
                        action: 'auth.2fa.success',
                        actor: $securityUser->toAuditActor(),
                        targetType: 'user',
                        targetId: $securityUser->getId(),
                        context: ['method' => 'totp'],
                        ipAddress: $request->getClientIp(),
                    ));

                    return $this->redirectAfterMfa($securityUser);
                }

                $this->auditLogger->log(new AuditEntry(
                    action: 'auth.2fa.failed',
                    actor: $securityUser->toAuditActor(),
                    targetType: 'user',
                    targetId: $securityUser->getId(),
                    context: ['method' => 'totp'],
                    ipAddress: $request->getClientIp(),
                ));

                $errorMessage = 'Der 6-stellige Bestaetigungscode ist ungueltig oder wurde bereits verwendet. Bitte pruefen Sie den aktuellen Code in Ihrer Authenticator-App.';
                $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
            }
        }

        return $this->render('identity/two_factor.html.twig', [
            'error_message' => $errorMessage,
            'show_recovery_section' => $showRecoverySection,
            'has_totp' => $securityUser->hasTotpEnabled(),
            'has_passkeys' => $securityUser->getPasskeyCount() > 0,
        ], new Response(status: $statusCode));
    }

    private function completeMfaLogin(Request $request): void
    {
        if ($request->hasSession()) {
            $request->getSession()->migrate(true);
        }

        $this->sessionIntegrity->markMfaVerified($request);
    }

    private function redirectAfterMfa(SecurityUser $securityUser): Response
    {
        $nextStep = MfaPolicy::nextOnboardingStep(
            $securityUser->mustChangePassword(),
            $securityUser->isSuperadmin(),
            $securityUser->getRoleId(),
            true,
        );

        if ($nextStep === MfaPolicy::ONBOARDING_PASSWORD) {
            return $this->redirectToRoute('app_profile');
        }

        return $this->redirectToRoute('app_dashboard');
    }
}
