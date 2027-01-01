<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Twig;

use App\Identity\Infrastructure\Security\SessionIntegritySubscriber;
use App\SharedKernel\Domain\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class SessionIdleTwigExtension extends AbstractExtension
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly SessionIntegritySubscriber $sessionIntegrity,
        private readonly ClockInterface $clock,
        #[Autowire(param: 'app.session_idle_warning_seconds')]
        private readonly int $warningSeconds = 120,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('kga_idle_session_meta', $this->getIdleSessionMeta(...)),
        ];
    }

    /**
     * @return array{serverNowMs: int, expiresAtMs: int, warningSeconds: int}
     */
    public function getIdleSessionMeta(): array
    {
        $nowMs = $this->clock->now()->getTimestamp() * 1000;
        $request = $this->requestStack->getCurrentRequest();
        $expiresAtMs = $request !== null
            ? $this->sessionIntegrity->getIdleExpiresAtMs($request)
            : $nowMs;

        return [
            'serverNowMs' => $nowMs,
            'expiresAtMs' => $expiresAtMs,
            'warningSeconds' => max(10, $this->warningSeconds),
        ];
    }
}
