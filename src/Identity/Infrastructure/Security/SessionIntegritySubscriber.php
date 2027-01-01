<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

final readonly class SessionIntegritySubscriber implements EventSubscriberInterface
{
    public const string SESSION_PASSWORD_FINGERPRINT_KEY = '_kga_pwd_fp';

    private const array MUST_CHANGE_PASSWORD_ALLOWED_ROUTES = [
        'app_profile',
        'app_profile_password',
        'app_logout',
        'app_avatar_show',
        'app_health',
    ];

    public function __construct(
        private TokenStorageInterface $tokenStorage,
        private UrlGeneratorInterface $urlGenerator,
        #[Autowire(param: 'kernel.secret')]
        private string $appSecret,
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

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof SecurityUser) {
            return;
        }

        $this->syncSessionFingerprint($event->getRequest(), $user->getPassword());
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

        if (!$user->isActive()) {
            $this->invalidateAndRedirect($event, $request, 'Ihr Benutzerkonto wurde deaktiviert.');

            return;
        }

        if ($request->hasSession()) {
            $session = $request->getSession();
            $storedFingerprint = $session->get(self::SESSION_PASSWORD_FINGERPRINT_KEY);
            $expectedFingerprint = $this->computeFingerprint($user->getPassword());

            if (is_string($storedFingerprint) && $storedFingerprint !== '' && !hash_equals($expectedFingerprint, $storedFingerprint)) {
                $this->invalidateAndRedirect(
                    $event,
                    $request,
                    'Ihre Sitzung wurde beendet, da das Passwort geaendert wurde. Bitte melden Sie sich erneut an.',
                );

                return;
            }
        }

        $route = $request->attributes->get('_route');
        if (
            $user->mustChangePassword()
            && is_string($route)
            && !in_array($route, self::MUST_CHANGE_PASSWORD_ALLOWED_ROUTES, true)
        ) {
            if ($request->hasSession()) {
                $session = $request->getSession();
                if ($session instanceof FlashBagAwareSessionInterface) {
                    $session->getFlashBag()->add(
                        'warning',
                        'Bitte aendern Sie zunaechst Ihr Passwort, bevor Sie fortfahren.',
                    );
                }
            }

            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_profile')));
        }
    }

    private function invalidateAndRedirect(RequestEvent $event, Request $request, string $message): void
    {
        $this->tokenStorage->setToken(null);

        if ($request->hasSession()) {
            $session = $request->getSession();
            $session->invalidate();
            if ($session instanceof FlashBagAwareSessionInterface) {
                $session->getFlashBag()->add('warning', $message);
            }
        }

        $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_login')));
    }
}
