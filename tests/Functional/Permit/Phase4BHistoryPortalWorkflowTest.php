<?php

declare(strict_types=1);

namespace App\Tests\Functional\Permit;

use App\Contracts\Crypto\BlindIndexInterface;
use App\Permit\Domain\PermitBlindIndexContext;
use App\Permit\Domain\PermitLifecycleState;
use App\Permit\Domain\PermitPaymentStatus;
use App\Permit\Domain\VehicleType;
use App\Permit\Infrastructure\Http\Controller\PermitHistoryController;
use App\Permit\Infrastructure\Persistence\Entity\PermitEntity;
use App\SharedKernel\Domain\EmailAddress;
use App\SharedKernel\Domain\LicensePlate;
use App\SharedKernel\Domain\PlotNumber;
use App\SharedKernel\Domain\Time\AppTimezone;
use App\Tests\Functional\DatabaseWebTestCase;
use Symfony\Component\Mime\Email;
use Symfony\Component\Uid\Uuid;

final class Phase4BHistoryPortalWorkflowTest extends DatabaseWebTestCase
{
    public function testNonEnumeratingMagicLinkRequestAndIdenticalRateLimitConsumption(): void
    {
        $baseNow = new \DateTimeImmutable('2026-07-15T10:00:00+02:00');
        $this->clock->setNow($baseNow);

        $knownEmail = 'anna.history@example.test';
        $unknownEmail = 'unbekannt.history@example.test';

        $this->seedPermit(
            code: 'HIS4B001',
            email: $knownEmail,
            firstName: 'Anna',
            lastName: 'Historie',
            plate: 'B-HI 101',
            plot: '42',
            paymentStatus: PermitPaymentStatus::PAID,
        );
        $this->entityManager->flush();

        // 1. Unknown email: 303 to /history?sent=1, identical generic message, ZERO email sent.
        $crawler = $this->client->request('GET', '/history');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $csrf = (string) $crawler->filter('form[data-history-request-form] input[name="_token"]')->attr('value');
        $botToken = (string) $crawler->filter('form[data-history-request-form] input[name="_bot_token"]')->attr('value');

        $this->clock->setNow($baseNow->modify('+5 seconds'));
        $this->client->request('POST', '/history', [
            '_token' => $csrf,
            '_bot_token' => $botToken,
            'hp_contact_website' => '',
            'email' => $unknownEmail,
        ]);

        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame('/history?sent=1', $this->client->getResponse()->headers->get('Location'));
        self::assertEmailCount(0);

        $unknownRendered = $this->client->followRedirect();
        $unknownBannerText = trim($unknownRendered->filter('[data-history-sent-banner]')->text());
        self::assertSame(PermitHistoryController::GENERIC_SENT_MESSAGE, $unknownBannerText);

        // 2. Known email: IDENTICAL 303 to /history?sent=1, IDENTICAL message, 1 email sent, zero raw token/email in DB.
        $crawlerKnown = $this->client->request('GET', '/history');
        $csrfKnown = (string) $crawlerKnown->filter('form[data-history-request-form] input[name="_token"]')->attr('value');
        $botTokenKnown = (string) $crawlerKnown->filter('form[data-history-request-form] input[name="_bot_token"]')->attr('value');

        $this->clock->setNow($baseNow->modify('+10 seconds'));
        $this->client->request('POST', '/history', [
            '_token' => $csrfKnown,
            '_bot_token' => $botTokenKnown,
            'hp_contact_website' => '',
            'email' => $knownEmail,
        ]);

        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame('/history?sent=1', $this->client->getResponse()->headers->get('Location'));
        self::assertEmailCount(1);

        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);
        $textBody = (string) $email->getTextBody();
        self::assertMatchesRegularExpression('/\/history\/access\?token=([a-f0-9]{64})/', $textBody);
        preg_match('/\/history\/access\?token=([a-f0-9]{64})/', $textBody, $matches);
        self::assertArrayHasKey(1, $matches);
        $rawToken = $matches[1];

        $knownRendered = $this->client->followRedirect();
        $knownBannerText = trim($knownRendered->filter('[data-history-sent-banner]')->text());
        self::assertSame($unknownBannerText, $knownBannerText);

        // Verify raw token and plaintext email are NEVER stored in history_access_tokens.
        $rows = $this->entityManager->getConnection()->fetchAllAssociative('SELECT * FROM history_access_tokens');
        self::assertCount(1, $rows);
        self::assertSame(hash('sha256', $rawToken), $rows[0]['token_hash']);
        self::assertNotSame($rawToken, $rows[0]['token_hash']);
        $serializedRow = json_encode($rows[0], JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString($rawToken, $serializedRow);
        self::assertStringNotContainsString($knownEmail, $serializedRow);

        // 3. Identical rate-limit consumption across unknown + known emails (limit = 5 per 15 min -> 6th returns 429).
        for ($i = 3; $i <= 5; ++$i) {
            $loopCrawler = $this->client->request('GET', '/history');
            $loopCsrf = (string) $loopCrawler->filter('form[data-history-request-form] input[name="_token"]')->attr('value');
            $loopBot = (string) $loopCrawler->filter('form[data-history-request-form] input[name="_bot_token"]')->attr('value');
            $this->clock->setNow($baseNow->modify(sprintf('+%d seconds', $i * 5)));
            $this->client->request('POST', '/history', [
                '_token' => $loopCsrf,
                '_bot_token' => $loopBot,
                'hp_contact_website' => '',
                'email' => $i % 2 === 0 ? $knownEmail : $unknownEmail,
            ]);
            self::assertSame(303, $this->client->getResponse()->getStatusCode());
        }

        $sixthCrawler = $this->client->request('GET', '/history');
        $sixthCsrf = (string) $sixthCrawler->filter('form[data-history-request-form] input[name="_token"]')->attr('value');
        $sixthBot = (string) $sixthCrawler->filter('form[data-history-request-form] input[name="_bot_token"]')->attr('value');
        $this->clock->setNow($baseNow->modify('+35 seconds'));
        $this->client->request('POST', '/history', [
            '_token' => $sixthCsrf,
            '_bot_token' => $sixthBot,
            'hp_contact_website' => '',
            'email' => $knownEmail,
        ]);
        self::assertSame(429, $this->client->getResponse()->getStatusCode());
    }

    public function testTokenFreePrgOverviewPdfDownloadReplayProtectionExpiryAndLogout(): void
    {
        $baseNow = new \DateTimeImmutable('2026-07-15T10:00:00+02:00');
        $this->clock->setNow($baseNow);

        $ownerEmail = 'clara.owner@example.test';
        $paidPermit = $this->seedPermit(
            code: 'HIS4B101',
            email: $ownerEmail,
            firstName: 'Clara',
            lastName: 'Besitzerin',
            plate: 'B-CL 401',
            plot: '18',
            paymentStatus: PermitPaymentStatus::PAID,
            internalComment: 'GEHEIMER_INTERNER_KOMMENTAR_XYZ',
        );
        $this->seedPermit(
            code: 'HIS4B102',
            email: $ownerEmail,
            firstName: 'Clara',
            lastName: 'Besitzerin',
            plate: null,
            plot: '18',
            paymentStatus: PermitPaymentStatus::UNPAID,
            vehicleType: VehicleType::SHARING,
            suspensionReason: 'GEHEIMER_SPERRGRUND_ABC',
            isSuspended: true,
        );
        $otherUsersPermit = $this->seedPermit(
            code: 'HIS4B999',
            email: 'fremder.nutzer@example.test',
            firstName: 'Fremd',
            lastName: 'Nutzer',
            plate: 'B-FR 999',
            plot: '99',
            paymentStatus: PermitPaymentStatus::PAID,
        );
        $emptyEmailPermit = $this->seedPermit(
            code: 'HIS4B000',
            email: null,
            firstName: 'Ohne',
            lastName: 'Mail',
            plate: 'B-OM 000',
            plot: '12',
            paymentStatus: PermitPaymentStatus::PAID,
        );
        $this->entityManager->flush();

        // Empty-session IDOR proof: unauthenticated requests MUST fail closed (403), even for permits with NULL email!
        $this->client->request('GET', '/history/pdf/'.$paidPermit->getId());
        self::assertSame(403, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control', ''));

        $this->client->request('GET', '/history/pdf/'.$emptyEmailPermit->getId());
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        $this->client->request('GET', '/history/overview');
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame('/history', $this->client->getResponse()->headers->get('Location'));

        // Request magic link for Clara.
        $rawToken = $this->requestMagicLinkAndExtractToken($ownerEmail, $baseNow);

        // Consume via GET /history/access?token=... -> MUST return 303 to token-free /history/overview with no-referrer & no-store!
        $this->client->request('GET', '/history/access?token='.$rawToken);
        $accessResponse = $this->client->getResponse();
        self::assertSame(303, $accessResponse->getStatusCode());
        self::assertSame('/history/overview', $accessResponse->headers->get('Location'));
        self::assertSame('no-referrer', $accessResponse->headers->get('Referrer-Policy'));
        self::assertStringContainsString('no-store', (string) $accessResponse->headers->get('Cache-Control', ''));
        self::assertStringContainsString('private', (string) $accessResponse->headers->get('Cache-Control', ''));

        // Follow redirect to /history/overview.
        $overviewCrawler = $this->client->followRedirect();
        $overviewResponse = $this->client->getResponse();
        self::assertSame(200, $overviewResponse->getStatusCode());
        self::assertSame('/history/overview', $this->client->getRequest()->getPathInfo());
        self::assertSame('', (string) $this->client->getRequest()->getQueryString());
        self::assertSame('no-referrer', $overviewResponse->headers->get('Referrer-Policy'));
        self::assertStringContainsString('no-store', (string) $overviewResponse->headers->get('Cache-Control', ''));

        $overviewHtml = (string) $overviewResponse->getContent();
        self::assertStringContainsString('HIS4B101', $overviewHtml);
        self::assertStringContainsString('HIS4B102', $overviewHtml);
        self::assertStringContainsString('Wechselndes Fahrzeug', $overviewHtml);
        self::assertStringContainsString('EFG-HIS4B102', $overviewHtml);
        self::assertStringNotContainsString('HIS4B999', $overviewHtml);
        self::assertStringNotContainsString('HIS4B000', $overviewHtml);
        // Zero internal comments or suspension reasons leaked!
        self::assertStringNotContainsString('GEHEIMER_INTERNER_KOMMENTAR_XYZ', $overviewHtml);
        self::assertStringNotContainsString('GEHEIMER_SPERRGRUND_ABC', $overviewHtml);

        // Authorized PDF download for Clara's permit succeeds with %PDF-, nosniff, no-store.
        $this->client->request('GET', '/history/pdf/'.$paidPermit->getId());
        $pdfResponse = $this->client->getResponse();
        self::assertSame(200, $pdfResponse->getStatusCode());
        self::assertSame('application/pdf', $pdfResponse->headers->get('Content-Type'));
        self::assertSame('nosniff', $pdfResponse->headers->get('X-Content-Type-Options'));
        self::assertStringContainsString('no-store', (string) $pdfResponse->headers->get('Cache-Control', ''));
        self::assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());

        // Cross-user IDOR proof: Clara CANNOT download User B's permit OR empty-email permit OR missing UUID!
        $this->client->request('GET', '/history/pdf/'.$otherUsersPermit->getId());
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        $this->client->request('GET', '/history/pdf/'.$emptyEmailPermit->getId());
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        $this->client->request('GET', '/history/pdf/'.Uuid::v4()->toRfc4122());
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        // Atomic single-use replay proof: reusing the exact same token fails cleanly!
        $this->client->request('GET', '/history/access?token='.$rawToken);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame('/history', $this->client->getResponse()->headers->get('Location'));

        // Logout revokes session grant immediately.
        $logoutCsrf = (string) $overviewCrawler->filter('form[data-history-logout-form] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/history/logout', ['_token' => $logoutCsrf]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame('/history', $this->client->getResponse()->headers->get('Location'));

        $this->client->request('GET', '/history/overview');
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame('/history', $this->client->getResponse()->headers->get('Location'));

        $this->client->request('GET', '/history/pdf/'.$paidPermit->getId());
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        // Zero raw PII or raw tokens in audit_logs for all history.* events!
        $this->assertNoRawPiiInHistoryAuditLogs([
            $ownerEmail,
            'fremder.nutzer@example.test',
            'Clara',
            'Besitzerin',
            'B-CL 401',
            $rawToken,
        ]);
    }

    public function testExpiredTokenAndExpiredSessionAreRejectedCleanly(): void
    {
        $baseNow = new \DateTimeImmutable('2026-07-15T12:00:00+02:00');
        $this->clock->setNow($baseNow);

        $ownerEmail = 'expiry.history@example.test';
        $permit = $this->seedPermit(
            code: 'HIS4B201',
            email: $ownerEmail,
            firstName: 'Emil',
            lastName: 'Ablauf',
            plate: 'B-EX 201',
            plot: '55',
            paymentStatus: PermitPaymentStatus::PAID,
        );
        $this->entityManager->flush();

        // 1. Expired token (+31 minutes) is rejected cleanly.
        $expiredToken = $this->requestMagicLinkAndExtractToken($ownerEmail, $baseNow);
        $this->clock->setNow($baseNow->modify('+31 minutes'));

        $this->client->request('GET', '/history/access?token='.$expiredToken);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame('/history', $this->client->getResponse()->headers->get('Location'));

        // 2. Valid token consumed, then session expires (+31 minutes) -> overview redirects and PDF returns 403.
        $freshNow = $baseNow->modify('+35 minutes');
        $this->clock->setNow($freshNow);
        $freshToken = $this->requestMagicLinkAndExtractToken($ownerEmail, $freshNow);

        $this->client->request('GET', '/history/access?token='.$freshToken);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame('/history/overview', $this->client->getResponse()->headers->get('Location'));

        $this->clock->setNow($freshNow->modify('+31 minutes'));

        $this->client->request('GET', '/history/overview');
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame('/history', $this->client->getResponse()->headers->get('Location'));

        $this->client->request('GET', '/history/pdf/'.$permit->getId());
        self::assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    private function requestMagicLinkAndExtractToken(string $email, \DateTimeImmutable $baseNow): string
    {
        $crawler = $this->client->request('GET', '/history');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $csrf = (string) $crawler->filter('form[data-history-request-form] input[name="_token"]')->attr('value');
        $botToken = (string) $crawler->filter('form[data-history-request-form] input[name="_bot_token"]')->attr('value');

        $this->clock->setNow($baseNow->modify('+5 seconds'));
        $this->client->request('POST', '/history', [
            '_token' => $csrf,
            '_bot_token' => $botToken,
            'hp_contact_website' => '',
            'email' => $email,
        ]);

        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertEmailCount(1);

        $message = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $message);
        preg_match('/\/history\/access\?token=([a-f0-9]{64})/', (string) $message->getTextBody(), $matches);
        self::assertArrayHasKey(1, $matches);

        return $matches[1];
    }

    private function seedPermit(
        string $code,
        ?string $email,
        string $firstName,
        string $lastName,
        ?string $plate,
        string $plot,
        PermitPaymentStatus $paymentStatus,
        VehicleType $vehicleType = VehicleType::PKW,
        ?string $internalComment = null,
        ?string $suspensionReason = null,
        bool $isSuspended = false,
    ): PermitEntity {
        /** @var BlindIndexInterface $blindIndex */
        $blindIndex = static::getContainer()->get(BlindIndexInterface::class);
        $tz = AppTimezone::default();

        $normalizedPlate = $plate !== null ? LicensePlate::fromString($plate) : null;
        $normalizedEmail = $email !== null ? EmailAddress::fromString($email) : null;
        $normalizedPlot = PlotNumber::fromString($plot);

        $permit = new PermitEntity(
            id: Uuid::v4()->toRfc4122(),
            code: $code,
            lifecycleState: PermitLifecycleState::ACTIVE,
            paymentStatus: $paymentStatus,
            templateKey: 'std_7',
            vehicleType: $vehicleType,
            purpose: 'Lieferung',
            validFrom: new \DateTimeImmutable('2026-07-10', $tz),
            validUntil: new \DateTimeImmutable('2026-07-20', $tz),
            priceCents: 300,
            firstName: $firstName,
            lastName: $lastName,
            email: $normalizedEmail?->toString(),
            phone: null,
            company: null,
            licensePlate: $normalizedPlate?->toDisplay(),
            internalComment: $internalComment,
            plotNumber: $normalizedPlot->toNormalized(),
            licensePlateBlindIndex: $normalizedPlate !== null
                ? $blindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, $normalizedPlate->toNormalized())
                : null,
            emailBlindIndex: $normalizedEmail !== null
                ? $blindIndex->compute(PermitBlindIndexContext::EMAIL, $normalizedEmail->toString())
                : null,
            now: $this->clock->now(),
        );

        if ($isSuspended) {
            $permit->suspend($suspensionReason ?? 'Testsperre', $this->clock->now());
        }

        $this->entityManager->persist($permit);

        return $permit;
    }

    /**
     * @param list<string> $forbiddenSubstrings
     */
    private function assertNoRawPiiInHistoryAuditLogs(array $forbiddenSubstrings): void
    {
        $rows = $this->entityManager->getConnection()->fetchAllAssociative(
            "SELECT action, target_id, context_json FROM audit_logs WHERE action LIKE 'history.%'",
        );
        self::assertNotEmpty($rows, 'Expected history.* audit log entries.');

        $actions = array_column($rows, 'action');
        self::assertContains('history.link_sent', $actions);
        self::assertContains('history.access_granted', $actions);
        self::assertContains('history.access_denied', $actions);
        self::assertContains('history.pdf_downloaded', $actions);
        self::assertContains('history.logout', $actions);

        $serialized = strtolower(json_encode($rows, JSON_THROW_ON_ERROR));
        foreach ($forbiddenSubstrings as $secret) {
            self::assertStringNotContainsString(
                strtolower($secret),
                $serialized,
                sprintf('Found forbidden PII/token substring "%s" in history.* audit logs.', $secret),
            );
        }
    }
}
