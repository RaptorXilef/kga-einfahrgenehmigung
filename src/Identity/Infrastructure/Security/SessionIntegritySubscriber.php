<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Domain\MfaPolicy;
use App\SharedKernel\Domain\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

final readonly class SessionIntegritySubscriber implements EventSubscriberInterface
{
    public const string SESSION_PASSWORD_FINGERPRINT_KEY = '_kga_pwd_fp';
    public const string SESSION_LAST_ACTIVITY_AT_KEY = '_kga_last_activity_at';
    public const string SESSION_MFA_VERIFIED_KEY = '_kga_mfa_verified';

    private const array PENDING_MFA_ALLOWED_ROUTES = [
        'app_login_2fa',
        'app_login_2fa_passkey_options',
        'app_login_2fa_passkey_verify',
        'app_logout',
        'app_health',
    ];

    private const array ONBOARDING_ALLOWED_ROUTES = [
        'app_profile',
        'app_profile_password',
        'app_account_security',
        'app_account_security_password',
        'app_account_security_totp_start',
        'app_account_security_totp_confirm',
        'app_account_security_totp_disable',
        'app_account_security_recovery_regenerate',
        'app_passkey_register_options',
        'app_passkey_register_verify',
        'app_passkey_delete',
        'app_account_step_up',
        'app_account_step_up_passkey_options',
        'app_account_step_up_passkey_verify',
        'app_api_session_keepalive',
        'app_logout',
        'app_avatar_show',
        'app_health',
    ];

    public function __construct(
        private TokenStorageInterface $tokenStorage,
        private UrlGeneratorInterface $urlGenerator,
        private ClockInterface $clock,
        #[Autowire(param: 'kernel.secret')]
        private string $appSecret,
        #[Autowire(param: 'app.session_idle_timeout')]
        private int $idleTimeoutSeconds = 1800,
    ) {
    }

    /**
     * @return array<string, array{0: string, 1: int}|string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => ['onLoginSuccess', -255],
            KernelEvents::REQUEST => ['onKernelRequest', 5],
        ];
    }

    public function computeFingerprint(string $passwordHash): string
    {
        return hash_hmac('sha256', $passwordHash, $this->appSecret);
    }

    public function syncSessionFingerprint(Request $request, string $passwordHash): void
    {
        if (!$request->hasSession()) {
            return;
        }

        $request->getSession()->set(
            self::SESSION_PASSWORD_FINGERPRINT_KEY,
            $this->computeFingerprint($passwordHash),
        );
    }

    public function markMfaVerified(Request $request): void
    {
        if (!$request->hasSession()) {
            return;
        }

        $session = $request->getSession();
        $session->set(self::SESSION_MFA_VERIFIED_KEY, true);
        $session->set(self::SESSION_LAST_ACTIVITY_AT_KEY, $this->clock->now()->getTimestamp());
    }

    public function isMfaPending(Request $request, SecurityUser $user): bool
    {
        if (!$user->hasActiveMfa()) {
            return false;
        }

        if (!$request->hasSession()) {
            return true;
        }

        return $request->getSession()->get(self::SESSION_MFA_VERIFIED_KEY) !== true;
    }

    public function touchActivity(Request $request): int
    {
        $nowTs = $this->clock->now()->getTimestamp();
        if ($request->hasSession()) {
            $request->getSession()->set(self::SESSION_LAST_ACTIVITY_AT_KEY, $nowTs);
        }

        return $nowTs;
    }

    public function getIdleExpiresAtMs(Request $request): int
    {
        $nowTs = $this->clock->now()->getTimestamp();
        $lastActivity = $nowTs;

        if ($request->hasSession()) {
            $stored = $request->getSession()->get(self::SESSION_LAST_ACTIVITY_AT_KEY);
            if (is_int($stored)) {
                $lastActivity = $stored;
            }
        }

        return ($lastActivity + $this->idleTimeoutSeconds) * 1000;
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof SecurityUser) {
            return;
        }

        $request = $event->getRequest();
        $this->syncSessionFingerprint($request, $user->getPassword());

        if ($request->hasSession()) {
            $session = $request->getSession();
            $session->set(self::SESSION_LAST_ACTIVITY_AT_KEY, $this->clock->now()->getTimestamp());
            $session->set(self::SESSION_MFA_VERIFIED_KEY, !$user->hasActiveMfa());
            $session->remove(StepUpService::SESSION_STEP_UP_AT_KEY);
        }

        if ($user->hasActiveMfa()) {
            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_login_2fa')));
        }
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $token = $this->tokenStorage->getToken();
        $user = $token?->getUser();
        if (!$user instanceof SecurityUser) {
            return;
        }

        $request = $event->getRequest();
        $isApiRequest = $this->isApiRequest($request);

        if (!$user->isActive()) {
            $this->invalidateSessionResponse(
                $event,
                $request,
                $isApiRequest,
                'account_inactive',
                'Ihr Benutzerkonto wurde deaktiviert.',
                false,
            );

            return;
        }

        $nowTs = $this->clock->now()->getTimestamp();
        if ($request->hasSession()) {
            $session = $request->getSession();
            $lastActivity = $session->get(self::SESSION_LAST_ACTIVITY_AT_KEY);

            if (is_int($lastActivity) && ($nowTs - $lastActivity) >= $this->idleTimeoutSeconds) {
                $this->invalidateSessionResponse(
                    $event,
                    $request,
                    $isApiRequest,
                    'session_expired',
                    'Ihre Sitzung ist wegen Inaktivitaet abgelaufen.',
                    true,
                );

                return;
            }

            $storedFingerprint = $session->get(self::SESSION_PASSWORD_FINGERPRINT_KEY);
            $expectedFingerprint = $this->computeFingerprint($user->getPassword());

            if (is_string($storedFingerprint) && $storedFingerprint !== '' && !hash_equals($expectedFingerprint, $storedFingerprint)) {
                $this->invalidateSessionResponse(
                    $event,
                    $request,
                    $isApiRequest,
                    'session_expired',
                    'Ihre Sitzung wurde beendet, da das Passwort geaendert wurde. Bitte melden Sie sich erneut an.',
                    false,
                );

                return;
            }

            $session->set(self::SESSION_LAST_ACTIVITY_AT_KEY, $nowTs);
        }

        $route = $request->attributes->get('_route');
        $routeName = is_string($route) ? $route : '';

        if ($this->isMfaPending($request, $user)) {
            if ($isApiRequest) {
                $event->setResponse(new JsonResponse([
                    'error' => 'mfa_required',
                    'message' => 'Bitte schliessen Sie zunaechst die Zwei-Faktor-Anmeldung ab.',
                ], Response::HTTP_UNAUTHORIZED));

                return;
            }

            if (!in_array($routeName, self::PENDING_MFA_ALLOWED_ROUTES, true)) {
                $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_login_2fa')));
            }

            return;
        }

        $onboardingStep = MfaPolicy::nextOnboardingStep(
            $user->mustChangePassword(),
            $user->isSuperadmin(),
            $user->getRoleId(),
            $user->hasActiveMfa(),
        );

        if ($onboardingStep === MfaPolicy::ONBOARDING_NONE) {
            return;
        }

        if (in_array($routeName, self::ONBOARDING_ALLOWED_ROUTES, true)) {
            return;
        }

        if ($isApiRequest) {
            $errorCode = $onboardingStep === MfaPolicy::ONBOARDING_PASSWORD
                ? 'password_change_required'
                : 'mfa_setup_required';
            $event->setResponse(new JsonResponse([
                'error' => $errorCode,
                'message' => 'Bitte schliessen Sie zunaechst die erforderliche Kontoeinrichtung ab.',
            ], Response::HTTP_FORBIDDEN));

            return;
        }

        if ($onboardingStep === MfaPolicy::ONBOARDING_PASSWORD) {
            $needsMfaNext = MfaPolicy::requiresMandatorySetup(
                $user->isSuperadmin(),
                $user->getRoleId(),
                $user->hasActiveMfa(),
            );
            $message = $needsMfaNext
                ? 'Bitte aendern Sie zunaechst Ihr Passwort und richten Sie anschliessend die Zwei-Faktor-Anmeldung ein.'
                : 'Bitte aendern Sie zunaechst Ihr Passwort, bevor Sie fortfahren.';

            $this->addWarningFlash($request, $message);
            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_profile')));

            return;
        }

        $this->addWarningFlash(
            $request,
            'Fuer Ihre Rolle ist eine Zwei-Faktor-Anmeldung erforderlich. Bitte richten Sie diese jetzt ein.',
        );
        $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_account_security')));
    }

    private function isApiRequest(Request $request): bool
    {
        $path = $request->getPathInfo();

        return $path === '/api' || str_starts_with($path, '/api/');
    }

    private function invalidateSessionResponse(
        RequestEvent $event,
        Request $request,
        bool $isApiRequest,
        string $errorCode,
        string $message,
        bool $isTimeout,
    ): void {
        $this->tokenStorage->setToken(null);

        if ($request->hasSession()) {
            $session = $request->getSession();
            $session->invalidate();
            if (!$isApiRequest && !$isTimeout && $session instanceof FlashBagAwareSessionInterface) {
                $session->getFlashBag()->add('warning', $message);
            }
        }

        if ($isApiRequest) {
            $event->setResponse(new JsonResponse([
                'error' => $errorCode,
                'message' => $message,
            ], Response::HTTP_UNAUTHORIZED));

            return;
        }

        $params = $isTimeout ? ['reason' => 'timeout'] : [];
        $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_login', $params)));
    }

    private function addWarningFlash(Request $request, string $message): void
    {
        if (!$request->hasSession()) {
            return;
        }

        $session = $request->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add('warning', $message);
        }
    }
}
