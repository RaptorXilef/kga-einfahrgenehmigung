<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Contracts\Audit\AuditActor;
use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\Event\LogoutEvent;

final readonly class AuthAuditSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private AuditLoggerInterface $auditLogger,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => ['onLoginSuccess', -10],
            LoginFailureEvent::class => ['onLoginFailure', 0],
            LogoutEvent::class => ['onLogout', 0],
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $request = $event->getRequest();
        // PasskeyController emits auth.passkey.login_success directly with passkey target metadata.
        if ($request->getPathInfo() === '/login/passkey/verify') {
            return;
        }

        $user = $event->getUser();
        if (!$user instanceof SecurityUser) {
            return;
        }

        $this->auditLogger->log(new AuditEntry(
            action: 'auth.login.success',
            actor: $user->toAuditActor(),
            targetType: 'user',
            targetId: $user->getId(),
            context: [
                'mfa_pending' => $user->hasActiveMfa(),
                'firewall' => $event->getFirewallName(),
            ],
            ipAddress: $request->getClientIp(),
        ));
    }

    public function onLoginFailure(LoginFailureEvent $event): void
    {
        $request = $event->getRequest();
        $attemptedIdentifier = trim($request->request->getString('_username'));
        if ($attemptedIdentifier !== '') {
            $attemptedIdentifier = mb_substr($attemptedIdentifier, 0, 80, 'UTF-8');
        }

        $exception = $event->getException();

        $this->auditLogger->log(new AuditEntry(
            action: 'auth.login.failed',
            actor: AuditActor::anonymous($attemptedIdentifier !== '' ? $attemptedIdentifier : null),
            targetType: 'auth',
            targetId: null,
            context: [
                'reason' => $exception->getMessageKey(),
                'firewall' => $event->getFirewallName(),
            ],
            ipAddress: $request->getClientIp(),
        ));
    }

    public function onLogout(LogoutEvent $event): void
    {
        $user = $event->getToken()?->getUser();
        $actor = $user instanceof SecurityUser
            ? $user->toAuditActor()
            : AuditActor::anonymous();

        $this->auditLogger->log(new AuditEntry(
            action: 'auth.logout',
            actor: $actor,
            targetType: $user instanceof SecurityUser ? 'user' : null,
            targetId: $user instanceof SecurityUser ? $user->getId() : null,
            context: [],
            ipAddress: $event->getRequest()->getClientIp(),
        ));
    }
}
