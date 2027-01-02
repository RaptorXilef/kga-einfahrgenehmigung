<?php

declare(strict_types=1);

namespace App\Tests\Unit\SharedKernel\Infrastructure\Http;

use App\SharedKernel\Infrastructure\Http\SecurityHeadersSubscriber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class SecurityHeadersSubscriberTest extends TestCase
{
    #[DataProvider('strictEnvironmentsProvider')]
    public function testStrictEnvironmentsEmitStrictCspWithoutDevRelaxations(string $environment): void
    {
        $subscriber = new SecurityHeadersSubscriber('', $environment);
        $response = $this->dispatchResponse($subscriber, '/login');

        $csp = (string) $response->headers->get('Content-Security-Policy', '');
        self::assertStringContainsString("default-src 'self'", $csp);
        self::assertStringContainsString("base-uri 'self'", $csp);
        self::assertStringContainsString("form-action 'self'", $csp);
        self::assertStringContainsString("object-src 'none'", $csp);
        self::assertStringContainsString("script-src 'self'", $csp);
        self::assertStringContainsString("style-src 'self'", $csp);
        self::assertStringContainsString("img-src 'self' data:", $csp);
        self::assertStringContainsString("font-src 'self'", $csp);
        self::assertStringContainsString("connect-src 'self'", $csp);
        self::assertStringContainsString("frame-ancestors 'none'", $csp);
        self::assertStringNotContainsString('unsafe-inline', $csp);
        self::assertStringNotContainsString('unsafe-eval', $csp);
        self::assertStringNotContainsString('127.0.0.1:5173', $csp);
        self::assertStringNotContainsString('5173', $csp);
        self::assertStringNotContainsString('ws:', $csp);

        self::assertSame('DENY', $response->headers->get('X-Frame-Options'));
        self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function strictEnvironmentsProvider(): iterable
    {
        yield 'prod' => ['prod'];
        yield 'test' => ['test'];
        yield 'staging' => ['staging'];
    }

    public function testDefaultConstructorFailsClosedToStrictCsp(): void
    {
        $subscriber = new SecurityHeadersSubscriber();
        $response = $this->dispatchResponse($subscriber, '/login');

        $csp = (string) $response->headers->get('Content-Security-Policy', '');
        self::assertStringContainsString("script-src 'self'", $csp);
        self::assertStringContainsString("style-src 'self'", $csp);
        self::assertStringNotContainsString('unsafe-inline', $csp);
        self::assertStringNotContainsString('unsafe-eval', $csp);
        self::assertStringNotContainsString('5173', $csp);
    }

    public function testDevEnvironmentAllowsWebDebugToolbarAndViteHmrWhileKeepingCoreHeaders(): void
    {
        $subscriber = new SecurityHeadersSubscriber('', 'dev');
        $response = $this->dispatchResponse($subscriber, '/login');

        $csp = (string) $response->headers->get('Content-Security-Policy', '');
        self::assertStringContainsString("default-src 'self'", $csp);
        self::assertStringContainsString("base-uri 'self'", $csp);
        self::assertStringContainsString("form-action 'self'", $csp);
        self::assertStringContainsString("object-src 'none'", $csp);
        self::assertStringContainsString("script-src 'self' 'unsafe-inline' 'unsafe-eval' http://127.0.0.1:5173", $csp);
        self::assertStringContainsString("style-src 'self' 'unsafe-inline' http://127.0.0.1:5173", $csp);
        self::assertStringContainsString("img-src 'self' data: http://127.0.0.1:5173", $csp);
        self::assertStringContainsString("font-src 'self' http://127.0.0.1:5173", $csp);
        self::assertStringContainsString("connect-src 'self' http://127.0.0.1:5173 ws://127.0.0.1:5173", $csp);
        self::assertStringContainsString("frame-ancestors 'none'", $csp);

        self::assertSame('DENY', $response->headers->get('X-Frame-Options'));
        self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        self::assertSame('no-store, private', $response->headers->get('Cache-Control'));
    }

    public function testProfilerAndWdtRoutesAreSkippedInDev(): void
    {
        $subscriber = new SecurityHeadersSubscriber('', 'dev');

        foreach (['/_wdt/abc123', '/_profiler/abc123'] as $path) {
            $response = $this->dispatchResponse($subscriber, $path);
            self::assertFalse($response->headers->has('Content-Security-Policy'));
            self::assertFalse($response->headers->has('X-Frame-Options'));
        }
    }

    public function testFinanceAndReportsRoutesEnforceNoStorePrivateCache(): void
    {
        $subscriber = new SecurityHeadersSubscriber('', 'prod');

        foreach (['/finance', '/finance/export/csv', '/reports'] as $path) {
            $response = $this->dispatchResponse($subscriber, $path);
            self::assertSame('no-store, private', $response->headers->get('Cache-Control'));
            self::assertSame('DENY', $response->headers->get('X-Frame-Options'));
        }
    }

    public function testCronEndpointsEnforceNoStoreAndNoReferrerHeaders(): void
    {
        $subscriber = new SecurityHeadersSubscriber('', 'prod');

        foreach (['/api/cron/payment-reminders', '/api/cron/spam-sync'] as $path) {
            $response = $this->dispatchResponse($subscriber, $path);
            self::assertSame('no-store, private', $response->headers->get('Cache-Control'));
            self::assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
            self::assertSame('DENY', $response->headers->get('X-Frame-Options'));
        }
    }

    private function dispatchResponse(SecurityHeadersSubscriber $subscriber, string $path): Response
    {
        $kernel = $this->createStub(HttpKernelInterface::class);
        $request = Request::create($path);
        $response = new Response('<html><body>ok</body></html>');
        $event = new ResponseEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST, $response);

        $subscriber->onKernelResponse($event);

        return $response;
    }
}
