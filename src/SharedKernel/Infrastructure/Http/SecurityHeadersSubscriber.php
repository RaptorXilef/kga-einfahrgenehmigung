<?php

declare(strict_types=1);

namespace App\SharedKernel\Infrastructure\Http;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final readonly class SecurityHeadersSubscriber implements EventSubscriberInterface
{
    public function __construct(
        #[Autowire(param: 'app.embed_frame_ancestors')]
        private string $embedFrameAncestors = '',
        #[Autowire(param: 'kernel.environment')]
        private string $environment = 'prod',
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => ['onKernelResponse', -255],
        ];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $path = $request->getPathInfo();
        if (str_starts_with($path, '/_wdt') || str_starts_with($path, '/_profiler')) {
            return;
        }

        $response = $event->getResponse();
        $headers = $response->headers;

        $isEmbedRoute = $path === '/embed' || str_starts_with($path, '/embed/');
        $allowedAncestors = $isEmbedRoute ? $this->parseFrameAncestors($this->embedFrameAncestors) : [];

        if ($allowedAncestors !== []) {
            $frameAncestorsDirective = "frame-ancestors 'self' ".implode(' ', $allowedAncestors);
            $headers->remove('X-Frame-Options');
        } else {
            $frameAncestorsDirective = "frame-ancestors 'none'";
            $headers->set('X-Frame-Options', 'DENY');
        }

        $isDev = $this->environment === 'dev';

        $cspDirectives = [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
            $isDev
                ? "script-src 'self' 'unsafe-inline' 'unsafe-eval' http://127.0.0.1:5173"
                : "script-src 'self'",
            $isDev
                ? "style-src 'self' 'unsafe-inline' http://127.0.0.1:5173"
                : "style-src 'self'",
            $isDev
                ? "img-src 'self' data: http://127.0.0.1:5173"
                : "img-src 'self' data:",
            $isDev
                ? "font-src 'self' http://127.0.0.1:5173"
                : "font-src 'self'",
            $isDev
                ? "connect-src 'self' http://127.0.0.1:5173 ws://127.0.0.1:5173"
                : "connect-src 'self'",
            $frameAncestorsDirective,
        ];

        $headers->set('Content-Security-Policy', implode('; ', $cspDirectives));
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set(
            'Referrer-Policy',
            $this->requiresNoReferrer($path) ? 'no-referrer' : 'strict-origin-when-cross-origin',
        );
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        if ($this->requiresNoStoreCache($path)) {
            $headers->set('Cache-Control', 'no-store, private');
            $headers->set('Pragma', 'no-cache');
        }
    }

    private function requiresNoReferrer(string $path): bool
    {
        return $path === '/verify'
            || str_starts_with($path, '/verify/')
            || $path === '/check'
            || str_starts_with($path, '/check/')
            || $path === '/history'
            || str_starts_with($path, '/history/')
            || str_starts_with($path, '/api/cron/');
    }

    /**
     * @return list<string>
     */
    private function parseFrameAncestors(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return [];
        }

        $tokens = preg_split('/[\s,]+/', $trimmed) ?: [];
        $valid = [];
        foreach ($tokens as $token) {
            if (preg_match('#^https://[a-zA-Z0-9.-]+(?::\d{1,5})?$#', $token) === 1) {
                $valid[] = $token;
            }
        }

        return array_values(array_unique($valid));
    }

    private function requiresNoStoreCache(string $path): bool
    {
        $sensitivePrefixes = [
            '/login',
            '/logout',
            '/health',
            '/verify',
            '/check',
            '/history',
            '/permits',
            '/permit',
            '/vouchers',
            '/checkout',
            '/success',
            '/forgot-password',
            '/reset-password',
            '/admin',
            '/account',
            '/api',
            '/dashboard',
            '/profile',
            '/users',
            '/roles',
            '/avatars',
            '/system',
            '/finance',
            '/reports',
        ];

        foreach ($sensitivePrefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }
}
