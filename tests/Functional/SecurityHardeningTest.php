<?php

declare(strict_types=1);

namespace App\Tests\Functional;

final class SecurityHardeningTest extends DatabaseWebTestCase
{
    public function testLoginResponseEnforcesStrictSecurityHeaders(): void
    {
        $this->client->request('GET', '/login');
        $response = $this->client->getResponse();

        self::assertSame(200, $response->getStatusCode());

        $csp = (string) $response->headers->get('Content-Security-Policy', '');
        self::assertStringContainsString("default-src 'self'", $csp);
        self::assertStringContainsString("script-src 'self'", $csp);
        self::assertStringContainsString("style-src 'self'", $csp);
        self::assertStringContainsString("object-src 'none'", $csp);
        self::assertStringContainsString("frame-ancestors 'none'", $csp);
        self::assertStringNotContainsString('unsafe-inline', $csp);
        self::assertStringNotContainsString('unsafe-eval', $csp);
        self::assertStringNotContainsString('5173', $csp);
        self::assertStringNotContainsString('ws:', $csp);

        self::assertSame('DENY', $response->headers->get('X-Frame-Options'));
        self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        self::assertSame('strict-origin-when-cross-origin', $response->headers->get('Referrer-Policy'));
        self::assertNotNull($response->headers->get('Permissions-Policy'));

        $cacheControl = (string) $response->headers->get('Cache-Control', '');
        self::assertStringContainsString('no-store', $cacheControl);
        self::assertStringContainsString('private', $cacheControl);
    }

    public function testHealthEndpointReturnsJsonWithStrictHeadersAndFixedClock(): void
    {
        $this->clock->setNow(new \DateTimeImmutable('2026-07-15T10:30:00+02:00'));

        $this->client->request('GET', '/health');
        $response = $this->client->getResponse();

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('DENY', $response->headers->get('X-Frame-Options'));
        self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));

        $payload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($payload);
        self::assertSame('ok', $payload['status'] ?? null);
        self::assertSame('2026-07-15', $payload['date'] ?? null);
        self::assertSame('2026-07-15T10:30:00+02:00', $payload['timestamp'] ?? null);
    }

    public function testAllTwigTemplatesComplyWithStrictCspAndZeroDialogsInTables(): void
    {
        $templatesDir = dirname(__DIR__, 2).'/templates';
        self::assertDirectoryExists($templatesDir);

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($templatesDir, \FilesystemIterator::SKIP_DOTS),
        );

        $scannedCount = 0;
        $violations = [];

        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile() || !str_ends_with($file->getFilename(), '.twig')) {
                continue;
            }

            ++$scannedCount;
            $path = str_replace('\\', '/', $file->getPathname());
            $content = (string) file_get_contents($file->getPathname());

            if (preg_match('/<script\b/i', $content) === 1) {
                $violations[] = sprintf('%s contains forbidden <script> tag', $path);
            }

            if (preg_match('/<style\b/i', $content) === 1) {
                $violations[] = sprintf('%s contains forbidden <style> tag', $path);
            }

            if (preg_match('/\son[a-z]+\s*=/i', $content) === 1) {
                $violations[] = sprintf('%s contains forbidden inline on*= handler', $path);
            }

            if (preg_match('/\sstyle\s*=/i', $content) === 1) {
                $violations[] = sprintf('%s contains forbidden inline style= attribute', $path);
            }

            if (preg_match('/\|\s*raw\b/i', $content) === 1) {
                $violations[] = sprintf('%s contains forbidden |raw Twig filter', $path);
            }

            if (preg_match('/<(?:td|tbody)\b[^>]*>.*?<dialog\b.*?<\/(?:td|tbody)>/is', $content) === 1) {
                $violations[] = sprintf('%s nests <dialog> inside <td> or <tbody>', $path);
            }
        }

        self::assertGreaterThan(0, $scannedCount, 'Expected at least one Twig template to scan.');
        self::assertSame([], $violations, implode("\n", $violations));
    }

    public function testProtectedRoutesFailClosedForAnonymousRequestsAndEnforceNoStoreHeaders(): void
    {
        foreach ([
            '/dashboard',
            '/profile',
            '/users',
            '/roles',
            '/avatars/user/missing',
            '/login/2fa',
            '/account/security',
            '/account/step-up',
            '/system/audit-log',
            '/system/email-templates',
            '/system/email-templates/payment_reminder/edit',
            '/permits',
            '/permits/lookup',
            '/permits/create',
            '/vouchers',
            '/vouchers/create',
            '/finance',
        ] as $route) {
            $this->client->request('GET', $route);
            $response = $this->client->getResponse();
            self::assertTrue(
                $response->isRedirect(),
                sprintf('Expected anonymous GET %s to redirect to /login, got %d.', $route, $response->getStatusCode()),
            );
            self::assertStringContainsString('/login', (string) $response->headers->get('Location'));
            self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control', ''));
        }

        // Anonymous POST /finance/export/csv must fail closed with redirect to /login + no-store.
        $this->client->request('POST', '/finance/export/csv');
        $exportResponse = $this->client->getResponse();
        self::assertTrue($exportResponse->isRedirect());
        self::assertStringContainsString('/login', (string) $exportResponse->headers->get('Location'));
        self::assertStringContainsString('no-store', (string) $exportResponse->headers->get('Cache-Control', ''));

        // Anonymous keepalive must fail closed with HTTP 401 JSON + no-store (never 302 HTML).
        $this->client->request('POST', '/api/session/keepalive');
        $keepaliveResponse = $this->client->getResponse();
        self::assertSame(401, $keepaliveResponse->getStatusCode());
        self::assertStringContainsString('no-store', (string) $keepaliveResponse->headers->get('Cache-Control', ''));
        $keepalivePayload = json_decode((string) $keepaliveResponse->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($keepalivePayload);
        self::assertSame('session_expired', $keepalivePayload['error'] ?? null);

        $this->client->request('POST', '/login/passkey/options');
        $passkeyOptionsResponse = $this->client->getResponse();
        self::assertSame(403, $passkeyOptionsResponse->getStatusCode());
        self::assertStringContainsString('no-store', (string) $passkeyOptionsResponse->headers->get('Cache-Control', ''));

        $this->client->request('GET', '/logout');
        self::assertSame(405, $this->client->getResponse()->getStatusCode());

        // Cron payment-reminders must reject GET (405) and fail closed on POST with no-store + no-referrer.
        $this->client->request('GET', '/api/cron/payment-reminders');
        self::assertSame(405, $this->client->getResponse()->getStatusCode());

        $this->client->request('POST', '/api/cron/payment-reminders');
        $cronResp = $this->client->getResponse();
        self::assertSame(403, $cronResp->getStatusCode());
        self::assertStringContainsString('no-store', (string) $cronResp->headers->get('Cache-Control', ''));
        self::assertSame('no-referrer', $cronResp->headers->get('Referrer-Policy'));
    }

    public function testHistoryRoutesEnforceNoReferrerNoStoreAndFailClosedPdfAccess(): void
    {
        $this->client->request('GET', '/history');
        $historyResponse = $this->client->getResponse();
        self::assertSame(200, $historyResponse->getStatusCode());
        self::assertSame('DENY', $historyResponse->headers->get('X-Frame-Options'));
        self::assertSame('no-referrer', $historyResponse->headers->get('Referrer-Policy'));
        self::assertStringContainsString('no-store', (string) $historyResponse->headers->get('Cache-Control', ''));
        self::assertStringContainsString('private', (string) $historyResponse->headers->get('Cache-Control', ''));

        $this->client->request('GET', '/history/access?token=invalid-token');
        $accessResponse = $this->client->getResponse();
        self::assertSame(303, $accessResponse->getStatusCode());
        self::assertSame('/history', $accessResponse->headers->get('Location'));
        self::assertSame('no-referrer', $accessResponse->headers->get('Referrer-Policy'));
        self::assertStringContainsString('no-store', (string) $accessResponse->headers->get('Cache-Control', ''));

        $this->client->request('GET', '/history/pdf/00000000-0000-4000-8000-000000000999');
        $pdfResponse = $this->client->getResponse();
        self::assertSame(403, $pdfResponse->getStatusCode());
        self::assertSame('nosniff', $pdfResponse->headers->get('X-Content-Type-Options'));
        self::assertSame('no-referrer', $pdfResponse->headers->get('Referrer-Policy'));
        self::assertStringContainsString('no-store', (string) $pdfResponse->headers->get('Cache-Control', ''));
    }
}
