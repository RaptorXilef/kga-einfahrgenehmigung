<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Http\Controller;

use App\Contracts\Audit\AuditActor;
use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Identity\Domain\MfaPolicy;
use App\Identity\Domain\SafeRedirectPath;
use App\Identity\Infrastructure\Persistence\Entity\UserPasskeyEntity;
use App\Identity\Infrastructure\Persistence\Repository\UserPasskeyRepository;
use App\Identity\Infrastructure\Persistence\Repository\UserRepository;
use App\Identity\Infrastructure\Security\SecurityUser;
use App\Identity\Infrastructure\Security\SessionIntegritySubscriber;
use App\Identity\Infrastructure\Security\StaffUserChecker;
use App\Identity\Infrastructure\Security\StepUpService;
use App\Identity\Infrastructure\WebAuthn\WebAuthnConfigurationException;
use App\Identity\Infrastructure\WebAuthn\WebAuthnService;
use App\Identity\Infrastructure\WebAuthn\WebAuthnVerificationException;
use App\SharedKernel\Domain\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccountStatusException;
use Symfony\Component\Uid\Uuid;

final class PasskeyController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UserPasskeyRepository $passkeyRepository,
        private readonly WebAuthnService $webAuthnService,
        private readonly SessionIntegritySubscriber $sessionIntegrity,
        private readonly StepUpService $stepUpService,
        private readonly StaffUserChecker $userChecker,
        private readonly Security $security,
        private readonly ClockInterface $clock,
        private readonly AuditLoggerInterface $auditLogger,
        #[Autowire(service: 'limiter.passkey_login')]
        private readonly RateLimiterFactoryInterface $passkeyLoginLimiter,
        #[Autowire(service: 'limiter.passkey_register')]
        private readonly RateLimiterFactoryInterface $passkeyRegisterLimiter,
        #[Autowire(service: 'limiter.mfa_totp')]
        private readonly RateLimiterFactoryInterface $mfaTotpLimiter,
        #[Autowire(service: 'limiter.step_up')]
        private readonly RateLimiterFactoryInterface $stepUpLimiter,
    ) {
    }

    #[Route('/account/security/passkeys/register/options', name: 'app_passkey_register_options', methods: ['POST'])]
    public function registerOptions(Request $request): JsonResponse
    {
        $securityUser = $this->getUser();
        if (!$securityUser instanceof SecurityUser) {
            return $this->jsonError('Anmeldung erforderlich.', Response::HTTP_UNAUTHORIZED);
        }

        $payload = $this->decodeJsonBody($request);
        if (!$this->isValidJsonCsrf($request, $payload, 'passkey_register')) {
            return $this->jsonError('Ungueltiges Sicherheits-Token (CSRF).', Response::HTTP_FORBIDDEN);
        }

        $limiterKey = ($request->getClientIp() ?? 'unknown').'|'.$securityUser->getId();
        if (!$this->passkeyRegisterLimiter->create($limiterKey)->consume(1)->isAccepted()) {
            return $this->jsonError(
                'Zu viele Passkey-Anfragen. Bitte warten Sie einige Minuten und versuchen Sie es erneut.',
                Response::HTTP_TOO_MANY_REQUESTS,
            );
        }

        $userEntity = $this->userRepository->findByIdWithRole($securityUser->getId());
        if ($userEntity === null) {
            return $this->jsonError('Benutzerkonto nicht gefunden.', Response::HTTP_UNAUTHORIZED);
        }

        $existingPasskeys = $this->passkeyRepository->findByUserIdOrdered($userEntity->getId());
        $stepUpError = $this->checkStepUpForRegistration($request, $userEntity->isSuperadmin(), $userEntity->getRole()->getId(), $userEntity->hasTotpEnabled(), count($existingPasskeys));
        if ($stepUpError !== null) {
            return $stepUpError;
        }

        try {
            $publicKey = $this->webAuthnService->createRegistrationOptions($request, $userEntity, $existingPasskeys);
        } catch (WebAuthnConfigurationException $e) {
            return $this->jsonError($e->getMessage(), Response::HTTP_SERVICE_UNAVAILABLE);
        } catch (WebAuthnVerificationException $e) {
            return $this->jsonError($e->getMessage(), Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse([
            'ok' => true,
            'publicKey' => $publicKey,
        ]);
    }

    #[Route('/account/security/passkeys/register/verify', name: 'app_passkey_register_verify', methods: ['POST'])]
    public function registerVerify(Request $request): JsonResponse
    {
        $securityUser = $this->getUser();
        if (!$securityUser instanceof SecurityUser) {
            return $this->jsonError('Anmeldung erforderlich.', Response::HTTP_UNAUTHORIZED);
        }

        $payload = $this->decodeJsonBody($request);
        if (!$this->isValidJsonCsrf($request, $payload, 'passkey_register')) {
            return $this->jsonError('Ungueltiges Sicherheits-Token (CSRF).', Response::HTTP_FORBIDDEN);
        }

        $limiterKey = ($request->getClientIp() ?? 'unknown').'|'.$securityUser->getId();
        $limiter = $this->passkeyRegisterLimiter->create($limiterKey);
        if (!$limiter->consume(1)->isAccepted()) {
            return $this->jsonError(
                'Zu viele Passkey-Anfragen. Bitte warten Sie einige Minuten und versuchen Sie es erneut.',
                Response::HTTP_TOO_MANY_REQUESTS,
            );
        }

        $userEntity = $this->userRepository->findByIdWithRole($securityUser->getId());
        if ($userEntity === null) {
            return $this->jsonError('Benutzerkonto nicht gefunden.', Response::HTTP_UNAUTHORIZED);
        }

        $existingCount = $this->passkeyRepository->countForUser($userEntity->getId());
        $isMandatoryOnboarding = MfaPolicy::requiresMandatorySetup(
            $userEntity->isSuperadmin(),
            $userEntity->getRole()->getId(),
            MfaPolicy::hasActiveMfa($userEntity->hasTotpEnabled(), $existingCount),
        );

        $stepUpError = $this->checkStepUpForRegistration($request, $userEntity->isSuperadmin(), $userEntity->getRole()->getId(), $userEntity->hasTotpEnabled(), $existingCount);
        if ($stepUpError !== null) {
            return $stepUpError;
        }

        $credentialJson = $this->extractCredentialJson($payload);
        if ($credentialJson === null) {
            return $this->jsonError('Ungueltige Passkey-Antwort.', Response::HTTP_BAD_REQUEST);
        }

        try {
            $verified = $this->webAuthnService->verifyRegistrationResponse($request, $userEntity, $credentialJson);
        } catch (WebAuthnConfigurationException $e) {
            return $this->jsonError($e->getMessage(), Response::HTTP_SERVICE_UNAVAILABLE);
        } catch (WebAuthnVerificationException $e) {
            return $this->jsonError($e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($this->passkeyRepository->findByCredentialIdHashWithUserAndRole($verified['credentialIdHash']) !== null) {
            return $this->jsonError('Dieser Passkey ist bereits registriert.', Response::HTTP_CONFLICT);
        }

        $rawLabel = is_string($payload['label'] ?? null) ? $payload['label'] : '';
        $label = WebAuthnService::sanitizeLabel($rawLabel);

        $passkey = new UserPasskeyEntity(
            id: Uuid::v4()->toRfc4122(),
            user: $userEntity,
            credentialIdHash: $verified['credentialIdHash'],
            credentialIdB64: $verified['credentialIdB64'],
            credentialRecordJson: $verified['credentialRecordJson'],
            label: $label,
            signCount: $verified['signCount'],
            now: $this->clock->now(),
        );
        $this->passkeyRepository->save($passkey);

        if ($isMandatoryOnboarding) {
            $this->sessionIntegrity->markMfaVerified($request);
        }

        $limiter->reset();
        $this->auditLogger->log(new AuditEntry(
            action: 'auth.passkey.registered',
            actor: $securityUser->toAuditActor(),
            targetType: 'passkey',
            targetId: $passkey->getId(),
            context: ['label' => $passkey->getLabel()],
            ipAddress: $request->getClientIp(),
        ));
        $this->addFlash('success', sprintf('Passkey "%s" wurde erfolgreich hinzugefuegt.', $passkey->getLabel()));

        return new JsonResponse([
            'ok' => true,
            'id' => $passkey->getId(),
            'label' => $passkey->getLabel(),
        ]);
    }

    #[Route('/account/security/passkeys/{id}/delete', name: 'app_passkey_delete', methods: ['POST'])]
    public function delete(string $id, Request $request): Response
    {
        $securityUser = $this->getUser();
        if (!$securityUser instanceof SecurityUser) {
            throw new AccessDeniedHttpException('Anmeldung erforderlich.');
        }

        if (!$this->isCsrfTokenValid('passkey_delete_'.$id, $request->request->getString('_token'))) {
            throw new AccessDeniedHttpException('Ungueltiges Sicherheits-Token (CSRF).');
        }

        $userEntity = $this->userRepository->findByIdWithRole($securityUser->getId());
        if ($userEntity === null) {
            return $this->redirectToRoute('app_login');
        }

        $passkey = $this->passkeyRepository->findByIdForUser($id, $userEntity->getId());
        if ($passkey === null) {
            throw new NotFoundHttpException('Passkey nicht gefunden.');
        }

        $passkeyCount = $this->passkeyRepository->countForUser($userEntity->getId());
        if (!MfaPolicy::canDeletePasskey(
            $userEntity->isSuperadmin(),
            $userEntity->getRole()->getId(),
            $userEntity->hasTotpEnabled(),
            $passkeyCount,
        )) {
            $this->addFlash(
                'danger',
                'Fuer Ihre Rolle ist mindestens ein aktiver zweiter Faktor erforderlich. Dieser letzte Passkey kann derzeit nicht entfernt werden.',
            );

            return $this->redirectToRoute('app_account_security');
        }

        $stepUpRedirect = $this->stepUpService->requireOrRedirect($request, $this->generateUrl('app_account_security'));
        if ($stepUpRedirect !== null) {
            return $stepUpRedirect;
        }

        $deletedId = $passkey->getId();
        $deletedLabel = $passkey->getLabel();
        $this->passkeyRepository->remove($passkey);

        $this->auditLogger->log(new AuditEntry(
            action: 'auth.passkey.deleted',
            actor: $securityUser->toAuditActor(),
            targetType: 'passkey',
            targetId: $deletedId,
            context: ['label' => $deletedLabel],
            ipAddress: $request->getClientIp(),
        ));

        $this->addFlash('success', sprintf('Passkey "%s" wurde entfernt.', $deletedLabel));

        return $this->redirectToRoute('app_account_security');
    }

    #[Route('/login/passkey/options', name: 'app_login_passkey_options', methods: ['POST'])]
    public function loginOptions(Request $request): JsonResponse
    {
        $payload = $this->decodeJsonBody($request);
        if (!$this->isValidJsonCsrf($request, $payload, 'passkey_login')) {
            return $this->jsonError('Ungueltiges Sicherheits-Token (CSRF).', Response::HTTP_FORBIDDEN);
        }

        $limiterKey = $request->getClientIp() ?? 'unknown';
        if (!$this->passkeyLoginLimiter->create($limiterKey)->consume(1)->isAccepted()) {
            return $this->jsonError(
                'Zu viele Anmeldeversuche per Passkey. Bitte warten Sie einige Minuten und versuchen Sie es erneut.',
                Response::HTTP_TOO_MANY_REQUESTS,
            );
        }

        $identifier = is_string($payload['username'] ?? null) ? trim($payload['username']) : '';
        $allowedPasskeys = [];
        $boundUserId = null;

        // Strictly non-enumerating: unknown, inactive, or passkey-less users all receive empty allowCredentials.
        if ($identifier !== '') {
            $candidate = $this->userRepository->findByLoginIdentifierWithRole($identifier);
            if ($candidate !== null && $candidate->isActive()) {
                $userPasskeys = $this->passkeyRepository->findByUserIdOrdered($candidate->getId());
                if ($userPasskeys !== []) {
                    $allowedPasskeys = $userPasskeys;
                    $boundUserId = $candidate->getId();
                }
            }
        }

        try {
            $publicKey = $this->webAuthnService->createAssertionOptions(
                $request,
                WebAuthnService::CEREMONY_LOGIN,
                $boundUserId,
                $allowedPasskeys,
            );
        } catch (WebAuthnConfigurationException $e) {
            return $this->jsonError($e->getMessage(), Response::HTTP_SERVICE_UNAVAILABLE);
        } catch (WebAuthnVerificationException $e) {
            return $this->jsonError($e->getMessage(), Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse([
            'ok' => true,
            'publicKey' => $publicKey,
        ]);
    }

    #[Route('/login/passkey/verify', name: 'app_login_passkey_verify', methods: ['POST'])]
    public function loginVerify(Request $request): JsonResponse
    {
        $payload = $this->decodeJsonBody($request);
        if (!$this->isValidJsonCsrf($request, $payload, 'passkey_login')) {
            return $this->jsonError('Ungueltiges Sicherheits-Token (CSRF).', Response::HTTP_FORBIDDEN);
        }

        $limiterKey = $request->getClientIp() ?? 'unknown';
        $limiter = $this->passkeyLoginLimiter->create($limiterKey);
        if (!$limiter->consume(1)->isAccepted()) {
            return $this->jsonError(
                'Zu viele Anmeldeversuche per Passkey. Bitte warten Sie einige Minuten und versuchen Sie es erneut.',
                Response::HTTP_TOO_MANY_REQUESTS,
            );
        }

        $credentialJson = $this->extractCredentialJson($payload);
        if ($credentialJson === null) {
            return $this->jsonError('Ungueltige Passkey-Anmeldeantwort.', Response::HTTP_BAD_REQUEST);
        }

        try {
            $verified = $this->webAuthnService->verifyAssertionResponse(
                $request,
                WebAuthnService::CEREMONY_LOGIN,
                null,
                $credentialJson,
                $this->passkeyRepository->findByCredentialIdHashWithUserAndRole(...),
            );
        } catch (WebAuthnConfigurationException $e) {
            return $this->jsonError($e->getMessage(), Response::HTTP_SERVICE_UNAVAILABLE);
        } catch (WebAuthnVerificationException $e) {
            $this->auditLogger->log(new AuditEntry(
                action: 'auth.passkey.login_failed',
                actor: AuditActor::anonymous(),
                targetType: 'auth',
                targetId: null,
                context: ['reason' => $e->getMessage()],
                ipAddress: $request->getClientIp(),
            ));

            return $this->jsonError($e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $passkey = $verified['passkey'];
        $userEntity = $passkey->getUser();
        $passkeyCount = $this->passkeyRepository->countForUser($userEntity->getId());
        $securityUser = SecurityUser::fromEntity($userEntity, $passkeyCount);

        try {
            $this->userChecker->checkPreAuth($securityUser);
            $this->userChecker->checkPostAuth($securityUser);
        } catch (AccountStatusException $e) {
            $this->auditLogger->log(new AuditEntry(
                action: 'auth.passkey.login_failed',
                actor: $securityUser->toAuditActor(),
                targetType: 'passkey',
                targetId: $passkey->getId(),
                context: ['reason' => $e->getMessageKey()],
                ipAddress: $request->getClientIp(),
            ));

            return $this->jsonError($e->getMessageKey(), Response::HTTP_FORBIDDEN);
        }

        $passkey->recordUsage($verified['updatedRecordJson'], $verified['signCount'], $this->clock->now());
        $this->passkeyRepository->save($passkey);

        $this->security->login($securityUser, 'form_login', 'main');

        if ($request->hasSession()) {
            $request->getSession()->migrate(true);
        }

        $this->sessionIntegrity->syncSessionFingerprint($request, $securityUser->getPassword());
        $this->sessionIntegrity->markMfaVerified($request);
        $limiter->reset();

        $this->auditLogger->log(new AuditEntry(
            action: 'auth.passkey.login_success',
            actor: $securityUser->toAuditActor(),
            targetType: 'passkey',
            targetId: $passkey->getId(),
            context: ['label' => $passkey->getLabel()],
            ipAddress: $request->getClientIp(),
        ));

        $redirectUrl = $securityUser->mustChangePassword()
            ? $this->generateUrl('app_profile')
            : $this->generateUrl('app_dashboard');

        return new JsonResponse([
            'ok' => true,
            'redirectUrl' => $redirectUrl,
        ]);
    }

    #[Route('/login/2fa/passkey/options', name: 'app_login_2fa_passkey_options', methods: ['POST'])]
    public function twoFactorOptions(Request $request): JsonResponse
    {
        $securityUser = $this->getUser();
        if (!$securityUser instanceof SecurityUser) {
            return $this->jsonError('Anmeldung erforderlich.', Response::HTTP_UNAUTHORIZED);
        }

        if (!$this->sessionIntegrity->isMfaPending($request, $securityUser)) {
            return new JsonResponse([
                'ok' => true,
                'redirectUrl' => $this->generateUrl('app_dashboard'),
            ]);
        }

        $payload = $this->decodeJsonBody($request);
        if (!$this->isValidJsonCsrf($request, $payload, 'login_2fa')) {
            return $this->jsonError('Ungueltiges Sicherheits-Token (CSRF).', Response::HTTP_FORBIDDEN);
        }

        $limiterKey = ($request->getClientIp() ?? 'unknown').'|'.$securityUser->getId();
        if (!$this->mfaTotpLimiter->create($limiterKey)->consume(1)->isAccepted()) {
            return $this->jsonError(
                'Zu viele fehlgeschlagene Versuche. Bitte warten Sie einige Minuten und versuchen Sie es erneut.',
                Response::HTTP_TOO_MANY_REQUESTS,
            );
        }

        $passkeys = $this->passkeyRepository->findByUserIdOrdered($securityUser->getId());
        if ($passkeys === []) {
            return $this->jsonError('Fuer dieses Konto sind keine Passkeys registriert.', Response::HTTP_BAD_REQUEST);
        }

        try {
            $publicKey = $this->webAuthnService->createAssertionOptions(
                $request,
                WebAuthnService::CEREMONY_TWO_FACTOR,
                $securityUser->getId(),
                $passkeys,
            );
        } catch (WebAuthnConfigurationException $e) {
            return $this->jsonError($e->getMessage(), Response::HTTP_SERVICE_UNAVAILABLE);
        } catch (WebAuthnVerificationException $e) {
            return $this->jsonError($e->getMessage(), Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse([
            'ok' => true,
            'publicKey' => $publicKey,
        ]);
    }

    #[Route('/login/2fa/passkey/verify', name: 'app_login_2fa_passkey_verify', methods: ['POST'])]
    public function twoFactorVerify(Request $request): JsonResponse
    {
        $securityUser = $this->getUser();
        if (!$securityUser instanceof SecurityUser) {
            return $this->jsonError('Anmeldung erforderlich.', Response::HTTP_UNAUTHORIZED);
        }

        if (!$this->sessionIntegrity->isMfaPending($request, $securityUser)) {
            return new JsonResponse([
                'ok' => true,
                'redirectUrl' => $this->generateUrl('app_dashboard'),
            ]);
        }

        $payload = $this->decodeJsonBody($request);
        if (!$this->isValidJsonCsrf($request, $payload, 'login_2fa')) {
            return $this->jsonError('Ungueltiges Sicherheits-Token (CSRF).', Response::HTTP_FORBIDDEN);
        }

        $limiterKey = ($request->getClientIp() ?? 'unknown').'|'.$securityUser->getId();
        $limiter = $this->mfaTotpLimiter->create($limiterKey);
        if (!$limiter->consume(1)->isAccepted()) {
            return $this->jsonError(
                'Zu viele fehlgeschlagene Versuche. Bitte warten Sie einige Minuten und versuchen Sie es erneut.',
                Response::HTTP_TOO_MANY_REQUESTS,
            );
        }

        $credentialJson = $this->extractCredentialJson($payload);
        if ($credentialJson === null) {
            return $this->jsonError('Ungueltige Passkey-Antwort.', Response::HTTP_BAD_REQUEST);
        }

        try {
            $verified = $this->webAuthnService->verifyAssertionResponse(
                $request,
                WebAuthnService::CEREMONY_TWO_FACTOR,
                $securityUser->getId(),
                $credentialJson,
                $this->passkeyRepository->findByCredentialIdHashWithUserAndRole(...),
            );
        } catch (WebAuthnConfigurationException $e) {
            return $this->jsonError($e->getMessage(), Response::HTTP_SERVICE_UNAVAILABLE);
        } catch (WebAuthnVerificationException $e) {
            return $this->jsonError($e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $passkey = $verified['passkey'];
        $passkey->recordUsage($verified['updatedRecordJson'], $verified['signCount'], $this->clock->now());
        $this->passkeyRepository->save($passkey);

        if ($request->hasSession()) {
            $request->getSession()->migrate(true);
        }

        $this->sessionIntegrity->markMfaVerified($request);
        $limiter->reset();

        $this->auditLogger->log(new AuditEntry(
            action: 'auth.passkey.2fa_success',
            actor: $securityUser->toAuditActor(),
            targetType: 'passkey',
            targetId: $passkey->getId(),
            context: ['label' => $passkey->getLabel()],
            ipAddress: $request->getClientIp(),
        ));

        $redirectUrl = $securityUser->mustChangePassword()
            ? $this->generateUrl('app_profile')
            : $this->generateUrl('app_dashboard');

        return new JsonResponse([
            'ok' => true,
            'redirectUrl' => $redirectUrl,
        ]);
    }

    #[Route('/account/step-up/passkey/options', name: 'app_account_step_up_passkey_options', methods: ['POST'])]
    public function stepUpOptions(Request $request): JsonResponse
    {
        $securityUser = $this->getUser();
        if (!$securityUser instanceof SecurityUser) {
            return $this->jsonError('Anmeldung erforderlich.', Response::HTTP_UNAUTHORIZED);
        }

        $payload = $this->decodeJsonBody($request);
        if (!$this->isValidJsonCsrf($request, $payload, 'account_step_up')) {
            return $this->jsonError('Ungueltiges Sicherheits-Token (CSRF).', Response::HTTP_FORBIDDEN);
        }

        $limiterKey = ($request->getClientIp() ?? 'unknown').'|'.$securityUser->getId();
        if (!$this->stepUpLimiter->create($limiterKey)->consume(1)->isAccepted()) {
            return $this->jsonError(
                'Zu viele fehlgeschlagene Bestaetigungsversuche. Bitte warten Sie einige Minuten.',
                Response::HTTP_TOO_MANY_REQUESTS,
            );
        }

        $passkeys = $this->passkeyRepository->findByUserIdOrdered($securityUser->getId());
        if ($passkeys === []) {
            return $this->jsonError('Fuer dieses Konto sind keine Passkeys registriert.', Response::HTTP_BAD_REQUEST);
        }

        try {
            $publicKey = $this->webAuthnService->createAssertionOptions(
                $request,
                WebAuthnService::CEREMONY_STEP_UP,
                $securityUser->getId(),
                $passkeys,
            );
        } catch (WebAuthnConfigurationException $e) {
            return $this->jsonError($e->getMessage(), Response::HTTP_SERVICE_UNAVAILABLE);
        } catch (WebAuthnVerificationException $e) {
            return $this->jsonError($e->getMessage(), Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse([
            'ok' => true,
            'publicKey' => $publicKey,
        ]);
    }

    #[Route('/account/step-up/passkey/verify', name: 'app_account_step_up_passkey_verify', methods: ['POST'])]
    public function stepUpVerify(Request $request): JsonResponse
    {
        $securityUser = $this->getUser();
        if (!$securityUser instanceof SecurityUser) {
            return $this->jsonError('Anmeldung erforderlich.', Response::HTTP_UNAUTHORIZED);
        }

        $payload = $this->decodeJsonBody($request);
        if (!$this->isValidJsonCsrf($request, $payload, 'account_step_up')) {
            return $this->jsonError('Ungueltiges Sicherheits-Token (CSRF).', Response::HTTP_FORBIDDEN);
        }

        $limiterKey = ($request->getClientIp() ?? 'unknown').'|'.$securityUser->getId();
        $limiter = $this->stepUpLimiter->create($limiterKey);
        if (!$limiter->consume(1)->isAccepted()) {
            return $this->jsonError(
                'Zu viele fehlgeschlagene Bestaetigungsversuche. Bitte warten Sie einige Minuten.',
                Response::HTTP_TOO_MANY_REQUESTS,
            );
        }

        $credentialJson = $this->extractCredentialJson($payload);
        if ($credentialJson === null) {
            return $this->jsonError('Ungueltige Passkey-Antwort.', Response::HTTP_BAD_REQUEST);
        }

        try {
            $verified = $this->webAuthnService->verifyAssertionResponse(
                $request,
                WebAuthnService::CEREMONY_STEP_UP,
                $securityUser->getId(),
                $credentialJson,
                $this->passkeyRepository->findByCredentialIdHashWithUserAndRole(...),
            );
        } catch (WebAuthnConfigurationException $e) {
            return $this->jsonError($e->getMessage(), Response::HTTP_SERVICE_UNAVAILABLE);
        } catch (WebAuthnVerificationException $e) {
            return $this->jsonError($e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $passkey = $verified['passkey'];
        $passkey->recordUsage($verified['updatedRecordJson'], $verified['signCount'], $this->clock->now());
        $this->passkeyRepository->save($passkey);

        $this->stepUpService->markVerified($request);
        $limiter->reset();
        $this->auditLogger->log(new AuditEntry(
            action: 'auth.passkey.step_up_success',
            actor: $securityUser->toAuditActor(),
            targetType: 'passkey',
            targetId: $passkey->getId(),
            context: ['label' => $passkey->getLabel()],
            ipAddress: $request->getClientIp(),
        ));
        $this->addFlash('success', 'Identitaet per Passkey bestaetigt. Sie koennen die geschuetzte Aktion jetzt ausfuehren.');

        $rawReturnTo = is_string($payload['return_to'] ?? null) ? $payload['return_to'] : null;
        $safeReturnTo = SafeRedirectPath::sanitize($rawReturnTo, $this->generateUrl('app_dashboard'));

        return new JsonResponse([
            'ok' => true,
            'redirectUrl' => $safeReturnTo,
        ]);
    }

    private function checkStepUpForRegistration(
        Request $request,
        bool $isSuperadmin,
        string $roleId,
        bool $hasTotp,
        int $existingPasskeyCount,
    ): ?JsonResponse {
        $isMandatoryOnboarding = MfaPolicy::requiresMandatorySetup(
            $isSuperadmin,
            $roleId,
            MfaPolicy::hasActiveMfa($hasTotp, $existingPasskeyCount),
        );

        if ($isMandatoryOnboarding || $this->stepUpService->isVerified($request)) {
            return null;
        }

        return new JsonResponse([
            'ok' => false,
            'error' => 'step_up_required',
            'message' => 'Bitte bestaetigen Sie zunaechst Ihre Identitaet, bevor Sie einen neuen Passkey hinzufuegen.',
            'redirectUrl' => $this->generateUrl('app_account_step_up', [
                'return_to' => $this->generateUrl('app_account_security'),
            ]),
        ], Response::HTTP_FORBIDDEN);
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonBody(Request $request): array
    {
        $content = trim($request->getContent());
        if ($content === '') {
            return [];
        }

        try {
            $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        if (!is_array($decoded)) {
            return [];
        }

        /* @var array<string, mixed> $decoded */
        return $decoded;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function isValidJsonCsrf(Request $request, array $payload, string $tokenId): bool
    {
        $headerToken = $request->headers->get('X-CSRF-Token');
        if (is_string($headerToken) && $headerToken !== '') {
            return $this->isCsrfTokenValid($tokenId, $headerToken);
        }

        $bodyToken = $payload['_token'] ?? null;
        if (is_string($bodyToken) && $bodyToken !== '') {
            return $this->isCsrfTokenValid($tokenId, $bodyToken);
        }

        return false;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function extractCredentialJson(array $payload): ?string
    {
        $credential = $payload['credential'] ?? null;
        if (!is_array($credential) || $credential === []) {
            return null;
        }

        try {
            return json_encode($credential, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
    }

    private function jsonError(string $message, int $status): JsonResponse
    {
        return new JsonResponse([
            'ok' => false,
            'message' => $message,
        ], $status);
    }
}
