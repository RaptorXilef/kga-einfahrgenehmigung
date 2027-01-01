<?php

declare(strict_types=1);

namespace App\Tests\Functional\Permit;

use App\Contracts\Audit\AuditActorType;
use App\Identity\Domain\PermissionCatalog;
use App\Identity\Domain\Username;
use App\Identity\Infrastructure\Persistence\Entity\RoleEntity;
use App\Identity\Infrastructure\Persistence\Entity\UserEntity;
use App\Identity\Infrastructure\Security\SecurityUser;
use App\Permit\Domain\PermitLifecycleState;
use App\Permit\Domain\PermitPaymentStatus;
use App\Permit\Domain\ProofOfWorkChallenge;
use App\Permit\Domain\VehicleType;
use App\Permit\Infrastructure\Persistence\Entity\DisposableEmailDomainEntity;
use App\Permit\Infrastructure\Persistence\Entity\PermitEntity;
use App\Permit\Infrastructure\Persistence\Repository\DisposableEmailDomainRepository;
use App\System\Infrastructure\Persistence\Entity\AuditLogEntity;
use App\Tests\Functional\DatabaseWebTestCase;
use App\Tests\Support\FakeHttpClient;
use App\Tests\Support\MutableClock;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

final class Phase3BPublicPermitAndAntiSpamWorkflowTest extends DatabaseWebTestCase
{
    /** @var array<string, string|null> */
    private array $envBackup = [];

    protected function tearDown(): void
    {
        if (static::$booted && static::getContainer()->has(FakeHttpClient::class)) {
            /** @var FakeHttpClient $fakeHttp */
            $fakeHttp = static::getContainer()->get(FakeHttpClient::class);
            $fakeHttp->reset();
        }
        $this->restoreEnvOverrides();
        parent::tearDown();
    }

    public function testEndToEndPublicApplicationDoubleOptInTokenPrgAndPdfDownload(): void
    {
        $baseNow = new \DateTimeImmutable('2026-07-15T10:00:00+02:00');
        $this->clock->setNow($baseNow);

        $crawler = $this->client->request('GET', '/');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        $csrfToken = (string) $crawler->filter('input[name="_token"]')->attr('value');
        $botToken = (string) $crawler->filter('input[name="_bot_token"]')->attr('value');

        // Advance clock past minSubmitSeconds (3s)
        $this->clock->setNow($baseNow->modify('+5 seconds'));

        $this->client->request('POST', '/', [
            '_token' => $csrfToken,
            '_bot_token' => $botToken,
            'hp_contact_website' => '',
            'template_key' => 'std_7',
            'vehicle_type' => 'pkw',
            'purpose' => 'liefer',
            'valid_from' => '2026-07-16',
            'plot_number' => '42a',
            'license_plate' => 'B-AB 1234',
            'first_name' => 'Max',
            'last_name' => 'Mustermann',
            'email' => 'max.mustermann@verein-berlin.test',
            'phone' => '030 5551234',
            'agree_agb' => '1',
            'agree_privacy' => '1',
            'agree_order' => '1',
        ]);

        $submitResponse = $this->client->getResponse();
        self::assertSame(303, $submitResponse->getStatusCode());
        self::assertSame('/verify', (string) $submitResponse->headers->get('Location'));

        // Capture verification email dispatched by Symfony Mailer
        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);

        $textBody = (string) $email->getTextBody();
        self::assertMatchesRegularExpression('/\/verify\?token=([a-f0-9]{64})/', $textBody);
        preg_match('/\/verify\?token=([a-f0-9]{64})/', $textBody, $tokenMatches);
        self::assertArrayHasKey(1, $tokenMatches);
        $rawToken = $tokenMatches[1];

        // GET /verify?token=... -> immediate 303 to clean token-free /permit/confirmation with no-referrer + no-store
        $this->client->request('GET', '/verify?token='.$rawToken);
        $verifyResponse = $this->client->getResponse();
        self::assertSame(303, $verifyResponse->getStatusCode());
        self::assertSame('/permit/confirmation', (string) $verifyResponse->headers->get('Location'));
        self::assertSame('no-referrer', $verifyResponse->headers->get('Referrer-Policy'));
        self::assertStringContainsString('no-store', (string) $verifyResponse->headers->get('Cache-Control', ''));

        // Follow redirect to confirmation page (zero PII/token in URL)
        $confirmCrawler = $this->client->followRedirect();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame('/permit/confirmation', $this->client->getRequest()->getPathInfo());
        self::assertSame('', (string) $this->client->getRequest()->getQueryString());

        $permitCode = trim($confirmCrawler->filter('.confirmation-code-value')->text());
        self::assertNotSame('', $permitCode);
        self::assertStringContainsString('EFG-', $confirmCrawler->text());
        self::assertStringContainsString('Als PDF speichern', $confirmCrawler->text());

        // Download session-authorized A4 PDF
        $this->client->request('GET', '/permit/pdf');
        $pdfResponse = $this->client->getResponse();
        self::assertSame(200, $pdfResponse->getStatusCode());
        self::assertSame('application/pdf', $pdfResponse->headers->get('Content-Type'));
        self::assertSame('nosniff', $pdfResponse->headers->get('X-Content-Type-Options'));
        self::assertStringContainsString('no-store', (string) $pdfResponse->headers->get('Cache-Control', ''));
        self::assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());

        // Token replay must fail cleanly and redirect 303 to token-free /verify
        $this->client->request('GET', '/verify?token='.$rawToken);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame('/verify', (string) $this->client->getResponse()->headers->get('Location'));

        // Verify zero raw PII leaked into audit_logs
        $this->assertNoRawPiiInAuditLogs(['max.mustermann@verein-berlin.test', 'Mustermann', 'B-AB 1234', '030 5551234']);
    }

    public function testManualSixDigitShortCodeVerificationPathSucceeds(): void
    {
        $baseNow = new \DateTimeImmutable('2026-07-15T10:00:00+02:00');
        $this->clock->setNow($baseNow);

        $crawler = $this->client->request('GET', '/');
        $csrfToken = (string) $crawler->filter('input[name="_token"]')->attr('value');
        $botToken = (string) $crawler->filter('input[name="_bot_token"]')->attr('value');

        $this->clock->setNow($baseNow->modify('+5 seconds'));
        $this->client->request('POST', '/', [
            '_token' => $csrfToken,
            '_bot_token' => $botToken,
            'hp_contact_website' => '',
            'template_key' => 'std_7',
            'vehicle_type' => 'lkw',
            'purpose' => 'bau',
            'valid_from' => '2026-07-16',
            'plot_number' => '18',
            'company' => 'Holzhandel Nord GmbH',
            'license_plate' => '',
            'first_name' => 'Erika',
            'last_name' => 'Musterfrau',
            'email' => 'erika@verein-berlin.test',
            'agree_agb' => '1',
            'agree_privacy' => '1',
            'agree_order' => '1',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());

        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);
        preg_match('/6-stelligen Bestaetigungscode.*?:\s*([0-9]{6})/', (string) $email->getTextBody(), $codeMatches);
        self::assertArrayHasKey(1, $codeMatches);
        $shortCode = $codeMatches[1];

        $verifyCrawler = $this->client->followRedirect();
        self::assertSame('/verify', $this->client->getRequest()->getPathInfo());
        $verifyCsrf = (string) $verifyCrawler->filter('form[action="/verify"] input[name="_token"]')->attr('value');

        $this->client->request('POST', '/verify', [
            '_token' => $verifyCsrf,
            'email' => 'erika@verein-berlin.test',
            'code' => $shortCode,
        ]);

        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame('/permit/confirmation', (string) $this->client->getResponse()->headers->get('Location'));
    }

    public function testAntiBotAntiSpamAndAntiFakemailDefensesWithZeroPiiAudit(): void
    {
        $baseNow = new \DateTimeImmutable('2026-07-15T10:00:00+02:00');
        $this->clock->setNow($baseNow);

        // 1. Honeypot blocked & audited without PII
        $crawler = $this->client->request('GET', '/');
        $csrf = (string) $crawler->filter('input[name="_token"]')->attr('value');
        $botToken = (string) $crawler->filter('input[name="_bot_token"]')->attr('value');
        $this->clock->setNow($baseNow->modify('+5 seconds'));

        $this->client->request('POST', '/', $this->validPayload($csrf, $botToken, [
            'hp_contact_website' => 'https://bot-filled.example',
            'email' => 'secret-honeypot@verein-berlin.test',
        ]));
        self::assertSame(422, $this->client->getResponse()->getStatusCode());

        // 2. Too-fast submit blocked (0s elapsed)
        $freshNow = $baseNow->modify('+20 seconds');
        $this->clock->setNow($freshNow);
        $crawler = $this->client->request('GET', '/');
        $csrf = (string) $crawler->filter('input[name="_token"]')->attr('value');
        $botToken = (string) $crawler->filter('input[name="_bot_token"]')->attr('value');

        $this->client->request('POST', '/', $this->validPayload($csrf, $botToken));
        self::assertSame(422, $this->client->getResponse()->getStatusCode());

        // 3. Disposable domain & subdomain blocked
        $this->clock->setNow($freshNow->modify('+5 seconds'));
        $this->client->request('POST', '/', $this->validPayload($csrf, $botToken, [
            'email' => 'spammer@sub.mailinator.com',
        ]));
        self::assertSame(422, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('Wegwerf-E-Mail', (string) $this->client->getResponse()->getContent());

        // 4. Admin explicit allow override unblocks domain
        $this->entityManager->persist(new DisposableEmailDomainEntity(
            id: Uuid::v4()->toRfc4122(),
            domain: 'mailinator.com',
            listType: DisposableEmailDomainEntity::LIST_ALLOW,
            source: DisposableEmailDomainEntity::SOURCE_MANUAL,
            updatedAt: $freshNow,
        ));
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/');
        $csrf = (string) $crawler->filter('input[name="_token"]')->attr('value');
        $botToken = (string) $crawler->filter('input[name="_bot_token"]')->attr('value');
        $this->clock->setNow($freshNow->modify('+12 seconds'));

        $this->client->request('POST', '/', $this->validPayload($csrf, $botToken, [
            'email' => 'allowed-override@sub.mailinator.com',
        ]));
        self::assertSame(303, $this->client->getResponse()->getStatusCode());

        // 5. URL spam in applicant name blocked
        $crawler = $this->client->request('GET', '/');
        $csrf = (string) $crawler->filter('input[name="_token"]')->attr('value');
        $botToken = (string) $crawler->filter('input[name="_bot_token"]')->attr('value');
        $this->clock->setNow($freshNow->modify('+20 seconds'));

        $this->client->request('POST', '/', $this->validPayload($csrf, $botToken, [
            'first_name' => 'Visit https://spam.example now',
            'email' => 'urlspam@verein-berlin.test',
        ]));
        self::assertSame(422, $this->client->getResponse()->getStatusCode());

        // Ensure zero raw PII leaked into audit_logs
        $this->assertNoRawPiiInAuditLogs([
            'secret-honeypot@verein-berlin.test',
            'spammer@sub.mailinator.com',
            'urlspam@verein-berlin.test',
            'Visit https://spam.example now',
            'Mustermann',
            'B-CD 5678',
        ]);
    }

    public function testProofOfWorkChallengeEnforcedAndSingleUseWhenEnabled(): void
    {
        $this->rebootClientWithEnv([
            'APP_ANTIBOT_POW_ENABLED' => '1',
            'APP_ANTIBOT_POW_DIFFICULTY' => '8',
        ]);

        $baseNow = new \DateTimeImmutable('2026-07-15T10:00:00+02:00');
        $this->clock->setNow($baseNow);

        $crawler = $this->client->request('GET', '/');
        $form = $crawler->filter('form[data-permit-apply-form]');
        $csrf = (string) $crawler->filter('input[name="_token"]')->attr('value');
        $botToken = (string) $crawler->filter('input[name="_bot_token"]')->attr('value');
        $powChallenge = (string) $crawler->filter('input[name="_pow_challenge"]')->attr('value');
        $powSalt = (string) $form->attr('data-pow-salt');
        self::assertNotSame('', $powChallenge);
        self::assertNotSame('', $powSalt);

        $this->clock->setNow($baseNow->modify('+5 seconds'));

        // Invalid PoW nonce rejected
        $this->client->request('POST', '/', $this->validPayload($csrf, $botToken, [
            '_pow_challenge' => $powChallenge,
            '_pow_nonce' => 'definitely-wrong-nonce-xyz',
        ]));
        self::assertSame(422, $this->client->getResponse()->getStatusCode());

        // Valid solved PoW accepted
        $solvedNonce = ProofOfWorkChallenge::solve($powSalt, 8);
        $this->client->request('POST', '/', $this->validPayload($csrf, $botToken, [
            '_pow_challenge' => $powChallenge,
            '_pow_nonce' => $solvedNonce,
        ]));
        self::assertSame(303, $this->client->getResponse()->getStatusCode());

        // Replaying the same solved PoW challenge is rejected
        $this->client->request('POST', '/', $this->validPayload($csrf, $botToken, [
            '_pow_challenge' => $powChallenge,
            '_pow_nonce' => $solvedNonce,
        ]));
        self::assertSame(422, $this->client->getResponse()->getStatusCode());
    }

    public function testPublicSubmitRateLimitEnforced(): void
    {
        $baseNow = new \DateTimeImmutable('2026-07-15T10:00:00+02:00');
        $this->clock->setNow($baseNow);

        $crawler = $this->client->request('GET', '/');
        $csrf = (string) $crawler->filter('input[name="_token"]')->attr('value');
        $botToken = (string) $crawler->filter('input[name="_bot_token"]')->attr('value');

        $statusCodes = [];
        for ($i = 0; $i < 11; ++$i) {
            $this->client->request('POST', '/', $this->validPayload($csrf, $botToken, [
                'hp_contact_website' => 'spam',
            ]));
            $statusCodes[] = $this->client->getResponse()->getStatusCode();
        }

        self::assertSame(429, $statusCodes[10]);
    }

    public function testCsrfProtectedPricePreviewAndDateInfoPostEndpoints(): void
    {
        $this->clock->setNow(new \DateTimeImmutable('2026-07-15T10:00:00+02:00'));

        // Missing CSRF -> 403
        $this->client->request('POST', '/api/permit/price-preview', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'template_key' => 'std_7',
            'vehicle_type' => 'lkw',
            'valid_from' => '2026-07-16',
        ], JSON_THROW_ON_ERROR));
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        // Fetch valid API CSRF from form
        $crawler = $this->client->request('GET', '/');
        $apiCsrf = (string) $crawler->filter('form[data-permit-apply-form]')->attr('data-api-csrf');

        $this->client->request('POST', '/api/permit/price-preview', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CSRF_TOKEN' => $apiCsrf,
        ], json_encode([
            'template_key' => 'std_7',
            'vehicle_type' => 'lkw',
            'valid_from' => '2026-07-16',
        ], JSON_THROW_ON_ERROR));
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $preview = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($preview);
        self::assertSame(1000, $preview['priceCents'] ?? null);
        self::assertSame('2026-07-22', $preview['validUntil'] ?? null);
        self::assertTrue($preview['showsCompany'] ?? false);

        $this->client->request('POST', '/api/permit/date-info', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CSRF_TOKEN' => $apiCsrf,
        ], json_encode([
            'valid_from' => '2026-12-24',
            'valid_until' => '2026-12-27',
        ], JSON_THROW_ON_ERROR));
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $dateInfo = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($dateInfo);
        self::assertNotEmpty($dateInfo['holidays'] ?? []);
    }

    public function testCheckEndpointProtectsPrivacyRejectsPlateEnumerationAndGatesLegacyHmac(): void
    {
        $now = new \DateTimeImmutable('2026-07-15T10:30:00+02:00');
        $this->clock->setNow($now);

        $permit = new PermitEntity(
            id: Uuid::v4()->toRfc4122(),
            code: 'ZM-CHECK777',
            lifecycleState: PermitLifecycleState::ACTIVE,
            paymentStatus: PermitPaymentStatus::PAID,
            templateKey: 'std_7',
            vehicleType: VehicleType::PKW,
            purpose: 'Lieferung',
            validFrom: new \DateTimeImmutable('2026-07-14', new \DateTimeZone('Europe/Berlin')),
            validUntil: new \DateTimeImmutable('2026-07-20', new \DateTimeZone('Europe/Berlin')),
            priceCents: 300,
            firstName: 'SecretFirst',
            lastName: 'SecretLast',
            email: 'holder@verein-berlin.test',
            phone: null,
            company: null,
            licensePlate: 'B-XY 9876',
            internalComment: 'CONFIDENTIAL_STAFF_NOTE',
            plotNumber: '55',
            licensePlateBlindIndex: null,
            emailBlindIndex: null,
            now: $now,
        );
        $permit->suspend('CONFIDENTIAL_SUSPENSION_REASON', $now);
        $this->entityManager->persist($permit);
        $this->entityManager->flush();

        // 1. Public /check?code=... shows suspended status WITHOUT leaking suspensionReason or internalComment
        $this->client->request('GET', '/check?code=ZM-CHECK777');
        $publicResp = $this->client->getResponse();
        self::assertSame(200, $publicResp->getStatusCode());
        self::assertSame('no-referrer', $publicResp->headers->get('Referrer-Policy'));
        self::assertStringContainsString('no-store', (string) $publicResp->headers->get('Cache-Control', ''));
        $publicHtml = (string) $publicResp->getContent();
        self::assertStringContainsString('ZM-CHECK777', $publicHtml);
        self::assertStringNotContainsString('CONFIDENTIAL_SUSPENSION_REASON', $publicHtml);
        self::assertStringNotContainsString('CONFIDENTIAL_STAFF_NOTE', $publicHtml);

        // 2. Public license-plate enumeration attempt returns NOT_FOUND
        $this->client->request('GET', '/check?code='.rawurlencode('B-XY 9876'));
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('keine Genehmigung gefunden', (string) $this->client->getResponse()->getContent());

        // 3. Legacy HMAC token rejected when APP_LEGACY_COMPAT_BOARD_HMAC_ENABLED=0
        $legacySecret = 'legacy-board-secret-1234567890';
        $legacyToken = hash_hmac('sha256', 'ZM-CHECK777', $legacySecret);
        $this->client->request('GET', '/check?code=ZM-CHECK777&token='.$legacyToken);
        self::assertStringNotContainsString('CONFIDENTIAL_SUSPENSION_REASON', (string) $this->client->getResponse()->getContent());

        // 4. Authenticated staff with permits.view sees staff details
        $this->seedStaffAndLogin($now);
        $this->client->request('GET', '/check?code=ZM-CHECK777');
        $staffHtml = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('CONFIDENTIAL_SUSPENSION_REASON', $staffHtml);
        self::assertStringContainsString('CONFIDENTIAL_STAFF_NOTE', $staffHtml);

        // 5. Legacy HMAC accepted ONLY when explicitly enabled with matching secret
        $this->rebootClientWithEnv([
            'APP_LEGACY_COMPAT_BOARD_HMAC_ENABLED' => '1',
            'APP_LEGACY_COMPAT_HMAC_SECRET' => $legacySecret,
        ]);
        $this->clock->setNow($now);

        $this->client->request('GET', '/check?code=ZM-CHECK777&token='.$legacyToken);
        $legacyResp = $this->client->getResponse();
        self::assertSame(200, $legacyResp->getStatusCode());
        self::assertSame('no-referrer', $legacyResp->headers->get('Referrer-Policy'));
        self::assertStringContainsString('no-store', (string) $legacyResp->headers->get('Cache-Control', ''));
        self::assertStringContainsString('CONFIDENTIAL_SUSPENSION_REASON', (string) $legacyResp->getContent());
    }

    public function testEmbedCspFailClosedAndConfiguredAllowlist(): void
    {
        // Default empty APP_EMBED_FRAME_ANCESTORS -> fail-closed
        $this->client->request('GET', '/embed');
        $defaultResp = $this->client->getResponse();
        self::assertSame(200, $defaultResp->getStatusCode());
        self::assertSame('DENY', $defaultResp->headers->get('X-Frame-Options'));
        self::assertStringContainsString("frame-ancestors 'none'", (string) $defaultResp->headers->get('Content-Security-Policy', ''));

        // Configured allowlist -> emitted ONLY on /embed, /login stays DENY
        $this->rebootClientWithEnv([
            'APP_EMBED_FRAME_ANCESTORS' => 'https://verein.example.de',
        ]);

        $this->client->request('GET', '/embed');
        $embedResp = $this->client->getResponse();
        self::assertSame(200, $embedResp->getStatusCode());
        self::assertNull($embedResp->headers->get('X-Frame-Options'));
        self::assertStringContainsString(
            "frame-ancestors 'self' https://verein.example.de",
            (string) $embedResp->headers->get('Content-Security-Policy', ''),
        );

        $this->client->request('GET', '/login');
        $loginResp = $this->client->getResponse();
        self::assertSame('DENY', $loginResp->headers->get('X-Frame-Options'));
        self::assertStringContainsString("frame-ancestors 'none'", (string) $loginResp->headers->get('Content-Security-Policy', ''));
    }

    public function testCronSpamSyncFailClosedAndPreservesManualEntries(): void
    {
        // Empty APP_CRON_TOKEN -> fail-closed 403
        $this->client->request('POST', '/api/cron/spam-sync');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        // Short (<16 chars) token -> fail-closed 403
        $this->rebootClientWithEnv(['APP_CRON_TOKEN' => 'too-short-123']);
        $this->client->request('POST', '/api/cron/spam-sync', [], [], ['HTTP_X_CRON_TOKEN' => 'too-short-123']);
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        // Valid configured token (>= 16 chars)
        $validToken = 'cron-sync-secret-token-2027-valid';
        $this->rebootClientWithEnv(['APP_CRON_TOKEN' => $validToken]);
        $now = new \DateTimeImmutable('2026-07-15T10:00:00+02:00');
        $this->clock->setNow($now);

        // Seed manual allow override that also appears in feed -> MUST NOT be overwritten
        $manualId = Uuid::v4()->toRfc4122();
        /** @var DisposableEmailDomainRepository $domainRepo */
        $domainRepo = $this->entityManager->getRepository(DisposableEmailDomainEntity::class);
        $domainRepo->save(new DisposableEmailDomainEntity(
            id: $manualId,
            domain: 'kept-manual.example',
            listType: DisposableEmailDomainEntity::LIST_ALLOW,
            source: DisposableEmailDomainEntity::SOURCE_MANUAL,
            updatedAt: $now,
        ));

        /** @var FakeHttpClient $fakeHttp */
        $fakeHttp = static::getContainer()->get(FakeHttpClient::class);
        $fakeHttp->setNextResponse(json_encode(['kept-manual.example', 'synced-burner.example'], JSON_THROW_ON_ERROR));

        // Rejects missing header, wrong header, and query param token
        $this->client->request('POST', '/api/cron/spam-sync');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        $this->client->request('POST', '/api/cron/spam-sync', [], [], ['HTTP_X_CRON_TOKEN' => 'wrong-token-value-123456']);
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        $this->client->request('POST', '/api/cron/spam-sync?token='.$validToken, [], [], ['HTTP_X_CRON_TOKEN' => $validToken]);
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        // Valid X-Cron-Token header succeeds
        $this->client->disableReboot();
        $this->client->request('POST', '/api/cron/spam-sync', [], [], ['HTTP_X_CRON_TOKEN' => $validToken]);
        $okResp = $this->client->getResponse();
        self::assertSame(200, $okResp->getStatusCode());
        self::assertStringContainsString('no-store', (string) $okResp->headers->get('Cache-Control', ''));
        $json = json_decode((string) $okResp->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($json);
        self::assertSame('ok', $json['status'] ?? null);
        self::assertSame(1, $json['added'] ?? null);
        self::assertSame(1, $json['preservedManual'] ?? null);

        $this->entityManager->clear();
        /** @var DisposableEmailDomainEntity|null $manual */
        $manual = $this->entityManager->getRepository(DisposableEmailDomainEntity::class)->findOneBy(['domain' => 'kept-manual.example']);
        self::assertNotNull($manual);
        self::assertSame($manualId, $manual->getId());
        self::assertSame($now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'), $manual->getUpdatedAt()->format('Y-m-d H:i:s'));
        self::assertSame(DisposableEmailDomainEntity::LIST_ALLOW, $manual->getListType());
        self::assertSame(DisposableEmailDomainEntity::SOURCE_MANUAL, $manual->getSource());

        /** @var list<AuditLogEntity> $cronAudits */
        $cronAudits = $this->entityManager->getRepository(AuditLogEntity::class)->findBy(['action' => 'system.spam_domains.synced']);
        self::assertNotEmpty($cronAudits);
        self::assertSame(AuditActorType::SYSTEM_CRON->value, $cronAudits[0]->getActorType());
    }

    /**
     * @param array<string, string> $overrides
     *
     * @return array<string, string>
     */
    private function validPayload(string $csrf, string $botToken, array $overrides = []): array
    {
        return array_merge([
            '_token' => $csrf,
            '_bot_token' => $botToken,
            'hp_contact_website' => '',
            'template_key' => 'std_7',
            'vehicle_type' => 'pkw',
            'purpose' => 'privat',
            'valid_from' => '2026-07-16',
            'plot_number' => '12',
            'license_plate' => 'B-CD 5678',
            'first_name' => 'Max',
            'last_name' => 'Mustermann',
            'email' => 'max@verein-berlin.test',
            'agree_agb' => '1',
            'agree_privacy' => '1',
            'agree_order' => '1',
        ], $overrides);
    }

    /**
     * @param list<string> $forbiddenPiiValues
     */
    private function assertNoRawPiiInAuditLogs(array $forbiddenPiiValues): void
    {
        $this->entityManager->clear();
        /** @var list<AuditLogEntity> $entries */
        $entries = $this->entityManager->getRepository(AuditLogEntity::class)->findAll();
        foreach ($entries as $entry) {
            $serialized = json_encode($entry->getContextJson(), JSON_THROW_ON_ERROR).' '.($entry->getTargetId() ?? '');
            foreach ($forbiddenPiiValues as $pii) {
                self::assertStringNotContainsString(
                    $pii,
                    $serialized,
                    sprintf('Audit entry "%s" leaked raw PII "%s".', $entry->getAction(), $pii),
                );
            }
        }
    }

    private function seedStaffAndLogin(\DateTimeImmutable $now): void
    {
        $inspectorRole = null;
        foreach (PermissionCatalog::defaultRoles() as $roleDef) {
            $role = new RoleEntity(
                id: $roleDef['id'],
                name: $roleDef['name'],
                description: $roleDef['description'],
                permissions: $roleDef['permissions'],
                isSystem: true,
                now: $now,
            );
            $this->entityManager->persist($role);
            if ($roleDef['id'] === 'role_inspector') {
                $inspectorRole = $role;
            }
        }
        self::assertNotNull($inspectorRole);

        $user = new UserEntity(
            id: Uuid::v4()->toRfc4122(),
            username: 'pruefer',
            usernameNormalized: Username::normalize('pruefer'),
            email: 'pruefer@verein-berlin.test',
            passwordHash: 'placeholder',
            role: $inspectorRole,
            directPermissions: [],
            isSuperadmin: false,
            isActive: true,
            mustChangePassword: false,
            now: $now,
        );
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user->changePasswordHash($hasher->hashPassword(SecurityUser::fromEntity($user), 'PrueferPass!123'), false, $now);
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $this->loginUserWithMfa('pruefer@verein-berlin.test', 'PrueferPass!123');
    }

    /**
     * @param array<string, string> $vars
     */
    private function rebootClientWithEnv(array $vars): void
    {
        foreach ($vars as $key => $value) {
            if (!array_key_exists($key, $this->envBackup)) {
                $this->envBackup[$key] = isset($_SERVER[$key]) && is_string($_SERVER[$key]) ? $_SERVER[$key] : null;
            }
            $_SERVER[$key] = $value;
            $_ENV[$key] = $value;
        }

        static::ensureKernelShutdown();
        $this->client = static::createClient();
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $this->entityManager = $entityManager;
        /** @var MutableClock $clock */
        $clock = static::getContainer()->get(MutableClock::class);
        $this->clock = $clock;
    }

    private function restoreEnvOverrides(): void
    {
        foreach ($this->envBackup as $key => $previous) {
            if ($previous === null) {
                unset($_SERVER[$key], $_ENV[$key]);
            } else {
                $_SERVER[$key] = $previous;
                $_ENV[$key] = $previous;
            }
        }
        $this->envBackup = [];
    }
}
