<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Domain\SafeRedirectPath;
use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Infrastructure\Security\StepUpGuardInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class StepUpService implements StepUpGuardInterface
{
    public const string SESSION_STEP_UP_AT_KEY = '_kga_step_up_at';

    public function __construct(
        private ClockInterface $clock,
        private UrlGeneratorInterface $urlGenerator,
        #[Autowire(param: 'app.step_up_ttl_seconds')]
        private int $ttlSeconds = 600,
    ) {
    }

    public function isVerified(Request $request): bool
    {
        return $this->remainingSeconds($request) > 0;
    }

    public function remainingSeconds(Request $request): int
    {
        if (!$request->hasSession()) {
            return 0;
        }

        $verifiedAt = $request->getSession()->get(self::SESSION_STEP_UP_AT_KEY);
        if (!is_int($verifiedAt)) {
            return 0;
        }

        $nowTs = $this->clock->now()->getTimestamp();
        if ($verifiedAt > $nowTs) {
            return 0;
        }

        $elapsed = $nowTs - $verifiedAt;
        if ($elapsed >= $this->ttlSeconds) {
            return 0;
        }

        return $this->ttlSeconds - $elapsed;
    }

    public function markVerified(Request $request): void
    {
        if (!$request->hasSession()) {
            return;
        }

        $request->getSession()->set(self::SESSION_STEP_UP_AT_KEY, $this->clock->now()->getTimestamp());
    }

    public function requireOrRedirect(Request $request, string $returnTo): ?RedirectResponse
    {
        if ($this->isVerified($request)) {
            return null;
        }

        $safeReturnTo = SafeRedirectPath::sanitize($returnTo, '/dashboard');
        if ($request->hasSession()) {
            $session = $request->getSession();
            if ($session instanceof FlashBagAwareSessionInterface) {
                $session->getFlashBag()->add(
                    'warning',
                    'Bitte bestaetigen Sie aus Sicherheitsgruenden erneut Ihr Passwort, um diese Aktion auszufuehren.',
                );
            }
        }

        return new RedirectResponse(
            $this->urlGenerator->generate('app_account_step_up', ['return_to' => $safeReturnTo]),
        );
    }
}
