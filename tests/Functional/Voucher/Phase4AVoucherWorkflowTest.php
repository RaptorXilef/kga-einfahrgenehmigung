<?php

declare(strict_types=1);

namespace App\Tests\Functional\Voucher;

use App\Identity\Domain\PermissionCatalog;
use App\Identity\Domain\Username;
use App\Identity\Infrastructure\Persistence\Entity\RoleEntity;
use App\Identity\Infrastructure\Persistence\Entity\UserEntity;
use App\Identity\Infrastructure\Security\SecurityUser;
use App\Permit\Domain\PermitPaymentStatus;
use App\Permit\Infrastructure\Persistence\Entity\PermitEntity;
use App\SharedKernel\Domain\VoucherCode;
use App\System\Infrastructure\Persistence\Entity\AuditLogEntity;
use App\Tests\Functional\DatabaseWebTestCase;
use App\Voucher\Domain\VoucherDiscountType;
use App\Voucher\Infrastructure\Persistence\Entity\VoucherEntity;
use App\Voucher\Infrastructure\Persistence\Entity\VoucherRedemptionEntity;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

final class Phase4AVoucherWorkflowTest extends DatabaseWebTestCase
{
    public function testPublicPricePreviewAndFullCheckoutWithFreeAndFixedVouchers(): void
    {
        $baseNow = new \DateTimeImmutable('2026-07-15T10:00:00+02:00');
        $this->clock->setNow($baseNow);

        $freeVoucher = $this->persistVoucher('KGA-FREE-100', VoucherDiscountType::FREE, 0, maxUses: 5);
        $percentVoucher = $this->persistVoucher('KGA-HALF-50', VoucherDiscountType::PERCENT, 50, maxUses: 5);
        $fixedVoucher = $this->persistVoucher('KGA-FIX-200', VoucherDiscountType::FIXED_CENTS, 200, maxUses: 5);
        $this->persistVoucher('KGA-STD14-ONLY', VoucherDiscountType::FREE, 0, maxUses: 5, allowedTemplateKey: 'std_14');

        // 1. Live POST /api/permit/price-preview with percent, free, fixed, and template-restricted vouchers
        $crawler = $this->client->request('GET', '/');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $apiCsrf = (string) $crawler->filter('form[data-permit-apply-form]')->attr('data-api-csrf');

        // 50% off PKW (3,00 EUR -> 1,50 EUR)
        $this->client->request(
            'POST',
            '/api/permit/price-preview',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $apiCsrf],
            json_encode([
                'template_key' => 'std_7',
                'vehicle_type' => 'pkw',
                'valid_from' => '2026-07-16',
                'voucher_code' => '  kga-half-50  ',
            ], JSON_THROW_ON_ERROR),
        );
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $halfJson = json_decode((string) $this->client->getResponse()->getContent(), true, 16, JSON_THROW_ON_ERROR);
        self::assertTrue($halfJson['voucherValid']);
        self::assertSame('3,00 EUR', $halfJson['basePriceFormatted']);
        self::assertSame('1,50 EUR', $halfJson['discountFormatted']);
        self::assertSame('1,50 EUR', $halfJson['finalPriceFormatted']);
        self::assertSame('50 % Rabatt', $halfJson['voucherLabel']);
        self::assertSame(150, $halfJson['discountCents']);
        self::assertSame(150, $halfJson['finalPriceCents']);

        // Template restriction mismatch on std_7
        $this->client->request(
            'POST',
            '/api/permit/price-preview',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $apiCsrf],
            json_encode([
                'template_key' => 'std_7',
                'vehicle_type' => 'pkw',
                'valid_from' => '2026-07-16',
                'voucher_code' => 'KGA-STD14-ONLY',
            ], JSON_THROW_ON_ERROR),
        );
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $mismatchJson = json_decode((string) $this->client->getResponse()->getContent(), true, 16, JSON_THROW_ON_ERROR);
        self::assertFalse($mismatchJson['voucherValid']);
        self::assertSame(0, $mismatchJson['discountCents']);
        self::assertSame('3,00 EUR', $mismatchJson['finalPriceFormatted']);

        // 2. Submit '/' with invalid voucher code -> rejected immediately with HTTP 422
        $csrf = (string) $crawler->filter('input[name="_token"]')->attr('value');
        $botToken = (string) $crawler->filter('input[name="_bot_token"]')->attr('value');
        $this->clock->setNow($baseNow->modify('+5 seconds'));

        $this->client->request('POST', '/', $this->applicationPayload($csrf, $botToken, [
            'voucher_code' => 'UNKNOWN-CODE-999',
        ]));
        self::assertSame(422, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('nicht gefunden', (string) $this->client->getResponse()->getContent());

        // 3. Submit '/' with 100% free voucher -> verify via token -> FREE permit & hidden wire transfer box
        $crawler = $this->client->request('GET', '/');
        $csrf = (string) $crawler->filter('input[name="_token"]')->attr('value');
        $botToken = (string) $crawler->filter('input[name="_bot_token"]')->attr('value');
        $this->clock->setNow($baseNow->modify('+12 seconds'));

        $this->client->request('POST', '/', $this->applicationPayload($csrf, $botToken, [
            'voucher_code' => 'kga-free-100',
            'email' => 'free.applicant@verein-berlin.test',
            'license_plate' => 'B-FR 100',
        ]));
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame('/verify', (string) $this->client->getResponse()->headers->get('Location'));

        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);
        $rawToken = $this->extractVerifyToken($email);

        $this->client->request('GET', '/verify?token='.$rawToken);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame('/permit/confirmation', (string) $this->client->getResponse()->headers->get('Location'));

        $confirmCrawler = $this->client->followRedirect();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $confirmText = $confirmCrawler->text();
        self::assertStringContainsString('KGA-FREE-100', $confirmText);
        self::assertStringContainsString('0,00 EUR', $confirmText);
        self::assertStringContainsString('Kostenfrei', $confirmText);
        self::assertStringNotContainsString('Zahlungshinweis:', $confirmText);

        $this->entityManager->clear();
        $permits = $this->entityManager->getRepository(PermitEntity::class)->findAll();
        self::assertCount(1, $permits);
        $freePermit = $permits[0];
        self::assertSame('KGA-FREE-100', $freePermit->getVoucherCode());
        self::assertSame(300, $freePermit->getDiscountCents());
        self::assertSame(0, $freePermit->getPriceCents());
        self::assertSame(PermitPaymentStatus::FREE, $freePermit->getPaymentStatus());

        $reloadedFree = $this->entityManager->find(VoucherEntity::class, $freeVoucher->getId());
        self::assertNotNull($reloadedFree);
        self::assertSame(1, $reloadedFree->getUsedCount());

        // Check voucher_redemptions row via both ORM read model and constructor invariants (zero PII columns)
        $redemptionEntities = $this->entityManager->getRepository(VoucherRedemptionEntity::class)->findAll();
        self::assertCount(1, $redemptionEntities);
        self::assertNotSame('', $redemptionEntities[0]->getId());
        self::assertSame($freeVoucher->getId(), $redemptionEntities[0]->getVoucher()->getId());
        self::assertSame($freePermit->getId(), $redemptionEntities[0]->getPermitId());
        self::assertSame(300, $redemptionEntities[0]->getDiscountCents());
        self::assertSame('2026-07-15', $redemptionEntities[0]->getRedeemedAt()->format('Y-m-d'));

        $probeRedemption = new VoucherRedemptionEntity(
            id: Uuid::v4()->toRfc4122(),
            voucher: $reloadedFree,
            permitId: $freePermit->getId(),
            discountCents: 300,
            redeemedAt: $baseNow,
        );
        self::assertSame(300, $probeRedemption->getDiscountCents());

        // 4. Submit '/embed' with fixed_cents voucher (2,00 EUR off 3,00 EUR -> 1,00 EUR UNPAID) via short code
        $embedCrawler = $this->client->request('GET', '/embed');
        $embedCsrf = (string) $embedCrawler->filter('input[name="_token"]')->attr('value');
        $embedBot = (string) $embedCrawler->filter('input[name="_bot_token"]')->attr('value');
        $this->clock->setNow($baseNow->modify('+20 seconds'));

        $this->client->request('POST', '/embed', $this->applicationPayload($embedCsrf, $embedBot, [
            'voucher_code' => 'KGA-FIX-200',
            'email' => 'fixed.applicant@verein-berlin.test',
            'license_plate' => 'B-FX 200',
            'plot_number' => '19',
        ]));
        self::assertSame(303, $this->client->getResponse()->getStatusCode());

        $fixedEmail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $fixedEmail);
        $shortCode = $this->extractShortCode($fixedEmail);

        $verifyPage = $this->client->followRedirect();
        $verifyCsrf = (string) $verifyPage->filter('form[action="/verify"] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/verify', [
            '_token' => $verifyCsrf,
            'email' => 'fixed.applicant@verein-berlin.test',
            'code' => $shortCode,
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());

        $fixedConfirm = $this->client->followRedirect();
        self::assertStringContainsString('KGA-FIX-200', $fixedConfirm->text());
        self::assertStringContainsString('1,00 EUR', $fixedConfirm->text());
        self::assertStringContainsString('Zahlungshinweis:', $fixedConfirm->text());

        $this->entityManager->clear();
        $reloadedFixed = $this->entityManager->find(VoucherEntity::class, $fixedVoucher->getId());
        self::assertNotNull($reloadedFixed);
        self::assertSame(1, $reloadedFixed->getUsedCount());
        self::assertSame(0, $this->entityManager->find(VoucherEntity::class, $percentVoucher->getId())?->getUsedCount());

        // Zero applicant PII in audit logs
        $this->assertNoRawPiiInAuditLogs(['free.applicant@verein-berlin.test', 'fixed.applicant@verein-berlin.test', 'B-FR 100', 'B-FX 200']);
    }

    public function testAtomicAntiToctouSingleUseVoucherRaceAndReplayProtection(): void
    {
        $baseNow = new \DateTimeImmutable('2026-07-15T10:00:00+02:00');
        $this->clock->setNow($baseNow);

        $singleUse = $this->persistVoucher('KGA-ONCE-1', VoucherDiscountType::FREE, 0, maxUses: 1);

        // Applicant A submits application using single-use voucher (passes preview because used_count == 0)
        $crawlerA = $this->client->request('GET', '/');
        $csrfA = (string) $crawlerA->filter('input[name="_token"]')->attr('value');
        $botA = (string) $crawlerA->filter('input[name="_bot_token"]')->attr('value');
        $this->clock->setNow($baseNow->modify('+5 seconds'));

        $this->client->request('POST', '/', $this->applicationPayload($csrfA, $botA, [
            'voucher_code' => 'KGA-ONCE-1',
            'email' => 'racer.one@verein-berlin.test',
            'license_plate' => 'B-RC 101',
            'plot_number' => '11',
        ]));
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        $emailA = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $emailA);
        $tokenA = $this->extractVerifyToken($emailA);

        // Applicant B ALSO submits application using the SAME single-use voucher before A verifies
        $crawlerB = $this->client->request('GET', '/');
        $csrfB = (string) $crawlerB->filter('input[name="_token"]')->attr('value');
        $botB = (string) $crawlerB->filter('input[name="_bot_token"]')->attr('value');
        $this->clock->setNow($baseNow->modify('+12 seconds'));

        $this->client->request('POST', '/', $this->applicationPayload($csrfB, $botB, [
            'voucher_code' => 'KGA-ONCE-1',
            'email' => 'racer.two@verein-berlin.test',
            'license_plate' => 'B-RC 202',
            'plot_number' => '12',
        ]));
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        $emailB = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $emailB);
        $tokenB = $this->extractVerifyToken($emailB);

        // Applicant A verifies first -> succeeds (used_count = 1, 1 permit created)
        $this->client->request('GET', '/verify?token='.$tokenA);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame('/permit/confirmation', (string) $this->client->getResponse()->headers->get('Location'));

        // Re-submitting tokenA immediately fails cleanly without duplicate permit
        $this->client->request('GET', '/verify?token='.$tokenA);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame('/verify', (string) $this->client->getResponse()->headers->get('Location'));

        // Applicant B verifies second -> fails cleanly with German error message, NO HTTP 500, NO over-redemption!
        $this->client->request('GET', '/verify?token='.$tokenB);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame('/verify', (string) $this->client->getResponse()->headers->get('Location'));
        $verifyAfterRace = $this->client->followRedirect();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('vollstaendig eingeloest', $verifyAfterRace->text());

        // Verify database invariants: used_count === 1, permits === 1, voucher_redemptions === 1
        $this->entityManager->clear();
        $reloaded = $this->entityManager->find(VoucherEntity::class, $singleUse->getId());
        self::assertNotNull($reloaded);
        self::assertSame(1, $reloaded->getUsedCount());
        self::assertCount(1, $this->entityManager->getRepository(PermitEntity::class)->findAll());
        $redemptionCount = (int) $this->entityManager->getConnection()->fetchOne('SELECT COUNT(*) FROM voucher_redemptions');
        self::assertSame(1, $redemptionCount);

        // Template restriction updated between submit and verify also rolls back cleanly
        $templateRestricted = $this->persistVoucher('KGA-TPL-RACE', VoucherDiscountType::FREE, 0, maxUses: 5);
        $crawlerC = $this->client->request('GET', '/');
        $csrfC = (string) $crawlerC->filter('input[name="_token"]')->attr('value');
        $botC = (string) $crawlerC->filter('input[name="_bot_token"]')->attr('value');
        $this->clock->setNow($baseNow->modify('+20 seconds'));

        $this->client->request('POST', '/', $this->applicationPayload($csrfC, $botC, [
            'voucher_code' => 'KGA-TPL-RACE',
            'email' => 'racer.three@verein-berlin.test',
            'license_plate' => 'B-RC 303',
            'plot_number' => '13',
        ]));
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        $emailC = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $emailC);
        $tokenC = $this->extractVerifyToken($emailC);

        // Restrict voucher to std_14 before verification click
        $this->entityManager->getConnection()->executeStatement(
            "UPDATE vouchers SET allowed_template_key = 'std_14' WHERE id = :id",
            ['id' => $templateRestricted->getId()],
        );

        $this->client->request('GET', '/verify?token='.$tokenC);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame('/verify', (string) $this->client->getResponse()->headers->get('Location'));
        $verifyAfterTemplateRace = $this->client->followRedirect();
        self::assertStringContainsString('gilt nicht fuer die gewaehlte Genehmigungsart', $verifyAfterTemplateRace->text());
        self::assertCount(1, $this->entityManager->getRepository(PermitEntity::class)->findAll());
    }

    public function testAdminVoucherCrudBatchToggleStepUpDeleteRbacAndNoStore(): void
    {
        $now = new \DateTimeImmutable('2026-07-15T10:00:00+02:00');
        $this->clock->setNow($now);

        $roles = $this->seedDefaultRoles($now);
        $admin = $this->makeUser('voucher-admin', $roles[PermissionCatalog::ROLE_ADMIN_ID], true, 'VoucherAdmin123!');
        $support = $this->makeUser('voucher-support', $roles[PermissionCatalog::ROLE_SUPPORT_ID], false, 'VoucherSupport123!');
        $inspector = $this->makeUser('voucher-inspector', $roles[PermissionCatalog::ROLE_INSPECTOR_ID], false, 'VoucherInspector123!');
        $this->entityManager->persist($admin);
        $this->entityManager->persist($support);
        $this->entityManager->persist($inspector);
        $this->entityManager->flush();
        $adminTotp = $this->enableTotpForUser($admin);

        // 1. Inspector (no vouchers.view) sees ZERO /vouchers links and gets 403
        $this->loginUserWithMfa('voucher-inspector', 'VoucherInspector123!');
        $dashCrawler = $this->client->request('GET', '/dashboard');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertCount(0, $dashCrawler->filter('a[href="/vouchers"]'));
        self::assertCount(0, $dashCrawler->filter('a[href="/vouchers/create"]'));

        $this->client->request('GET', '/vouchers');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        // 2. Support (view/create/suspend, NO delete) sees /vouchers, NO delete button, gets 403 on delete
        $this->client->restart();
        $this->loginUserWithMfa('voucher-support', 'VoucherSupport123!');
        $existing = $this->persistVoucher('KGA-SUP-01', VoucherDiscountType::PERCENT, 20, maxUses: 10);

        $supportList = $this->client->request('GET', '/vouchers');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control', ''));
        self::assertCount(0, $supportList->filter('#voucher-delete-dialog'));
        self::assertStringContainsString('KGA-SUP-01', $supportList->text());

        $this->client->request('POST', sprintf('/vouchers/%s/delete', $existing->getId()), [
            '_token' => 'any',
        ]);
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        // 3. Admin (MFA + Step-Up): Create single, create batch, edit, toggle, Step-Up-protected delete
        $this->client->restart();
        $this->loginUserWithMfa('voucher-admin', 'VoucherAdmin123!', $adminTotp);

        // Create single fixed_cents voucher
        $createCrawler = $this->client->request('GET', '/vouchers/create');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control', ''));
        $createCsrf = (string) $createCrawler->filter('form[data-voucher-form] input[name="_token"]')->attr('value');

        $this->client->request('POST', '/vouchers/create', [
            '_token' => $createCsrf,
            'code' => 'SOMMER-2026',
            'prefix' => 'V',
            'batch_count' => '1',
            'discount_type' => 'fixed_cents',
            'discount_value' => '4,50',
            'max_uses' => '3',
            'valid_from' => '2026-07-01',
            'valid_until' => '2026-08-31',
            'allowed_template_key' => 'std_7',
            'note' => 'Vorstandsaktion Sommer',
            'is_active' => '1',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        $listAfterCreate = $this->client->followRedirect();
        self::assertStringContainsString('SOMMER-2026', $listAfterCreate->text());
        self::assertStringContainsString('Festbetrag (-4,50 EUR)', $listAfterCreate->text());

        // Create batch of 5 vouchers
        $batchCrawler = $this->client->request('GET', '/vouchers/create');
        $batchCsrf = (string) $batchCrawler->filter('form[data-voucher-form] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/vouchers/create', [
            '_token' => $batchCsrf,
            'code' => '',
            'prefix' => 'AKTION',
            'batch_count' => '5',
            'discount_type' => 'free',
            'discount_value' => '',
            'max_uses' => '1',
            'valid_from' => '',
            'valid_until' => '',
            'allowed_template_key' => '',
            'note' => 'Arbeitseinsatz',
            'is_active' => '1',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());

        $this->entityManager->clear();
        $sommerVoucher = $this->entityManager->getRepository(VoucherEntity::class)->findOneBy(['code' => 'SOMMER-2026']);
        self::assertNotNull($sommerVoucher);
        self::assertSame(450, $sommerVoucher->getDiscountValue());
        self::assertCount(7, $this->entityManager->getRepository(VoucherEntity::class)->findAll());

        // Edit voucher
        $editCrawler = $this->client->request('GET', sprintf('/vouchers/%s/edit', $sommerVoucher->getId()));
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $editCsrf = (string) $editCrawler->filter('form[data-voucher-form] input[name="_token"]')->attr('value');
        $this->client->request('POST', sprintf('/vouchers/%s/edit', $sommerVoucher->getId()), [
            '_token' => $editCsrf,
            'max_uses' => '10',
            'valid_from' => '2026-07-01',
            'valid_until' => '2026-09-30',
            'allowed_template_key' => 'std_7',
            'note' => 'Aktualisierte Notiz',
            'is_active' => '1',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());

        // Toggle active -> inactive
        $listCrawler = $this->client->followRedirect();
        $toggleAction = sprintf('/vouchers/%s/toggle', $sommerVoucher->getId());
        $toggleCsrf = (string) $listCrawler->filter(sprintf('form[action="%s"] input[name="_token"]', $toggleAction))->attr('value');
        $this->client->request('POST', $toggleAction, ['_token' => $toggleCsrf]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());

        $this->entityManager->clear();
        $toggled = $this->entityManager->find(VoucherEntity::class, $sommerVoucher->getId());
        self::assertNotNull($toggled);
        self::assertFalse($toggled->isActive());

        // Filter inactive returns SOMMER-2026
        $filteredCrawler = $this->client->request('GET', '/vouchers?status=inactive&discount_type=fixed_cents');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('SOMMER-2026', $filteredCrawler->text());

        // Delete WITHOUT Step-Up -> redirects to /account/step-up, voucher still exists
        $deleteTrigger = $filteredCrawler->filter(sprintf('button[data-row-action="/vouchers/%s/delete"]', $sommerVoucher->getId()));
        $deleteCsrf = (string) $deleteTrigger->attr('data-row-csrf');

        $this->client->request('POST', sprintf('/vouchers/%s/delete', $sommerVoucher->getId()), ['_token' => $deleteCsrf]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        self::assertStringContainsString('/account/step-up', (string) $this->client->getResponse()->headers->get('Location'));

        $this->entityManager->clear();
        self::assertNotNull($this->entityManager->find(VoucherEntity::class, $sommerVoucher->getId()));

        // Complete Step-Up -> Delete succeeds!
        $this->verifyStepUp('VoucherAdmin123!', '/vouchers');
        $afterStepUp = $this->client->request('GET', '/vouchers');
        $freshDeleteCsrf = (string) $afterStepUp
            ->filter(sprintf('button[data-row-action="/vouchers/%s/delete"]', $sommerVoucher->getId()))
            ->attr('data-row-csrf');

        $this->client->request('POST', sprintf('/vouchers/%s/delete', $sommerVoucher->getId()), ['_token' => $freshDeleteCsrf]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());

        $this->entityManager->clear();
        self::assertNull($this->entityManager->find(VoucherEntity::class, $sommerVoucher->getId()));

        // Audit actions present
        $actions = array_map(
            static fn (AuditLogEntity $log): string => $log->getAction(),
            $this->entityManager->getRepository(AuditLogEntity::class)->findAll(),
        );
        self::assertContains('voucher.created', $actions);
        self::assertContains('voucher.batch_created', $actions);
        self::assertContains('voucher.updated', $actions);
        self::assertContains('voucher.toggled', $actions);
        self::assertContains('voucher.deleted', $actions);
    }

    private function persistVoucher(
        string $code,
        VoucherDiscountType $type,
        int $value,
        ?int $maxUses = null,
        ?string $allowedTemplateKey = null,
    ): VoucherEntity {
        $voucher = new VoucherEntity(
            id: Uuid::v4()->toRfc4122(),
            code: VoucherCode::fromString($code),
            discountType: $type,
            discountValue: $value,
            maxUses: $maxUses,
            validFrom: null,
            validUntil: null,
            allowedTemplateKey: $allowedTemplateKey,
            isActive: true,
            note: 'Test Voucher',
            createdByUserId: null,
            now: $this->clock->now(),
        );
        $this->entityManager->persist($voucher);
        $this->entityManager->flush();

        return $voucher;
    }

    /**
     * @param array<string, string> $overrides
     *
     * @return array<string, string>
     */
    private function applicationPayload(string $csrf, string $botToken, array $overrides = []): array
    {
        return array_merge([
            '_token' => $csrf,
            '_bot_token' => $botToken,
            'hp_contact_website' => '',
            'template_key' => 'std_7',
            'vehicle_type' => 'pkw',
            'purpose' => 'liefer',
            'valid_from' => '2026-07-16',
            'plot_number' => '42',
            'license_plate' => 'B-VT 100',
            'first_name' => 'Test',
            'last_name' => 'Applicant',
            'email' => 'applicant@verein-berlin.test',
            'phone' => '',
            'voucher_code' => '',
            'agree_agb' => '1',
            'agree_privacy' => '1',
            'agree_order' => '1',
        ], $overrides);
    }

    private function extractVerifyToken(Email $email): string
    {
        $textBody = (string) $email->getTextBody();
        self::assertMatchesRegularExpression('/\/verify\?token=([a-f0-9]{64})/', $textBody);
        preg_match('/\/verify\?token=([a-f0-9]{64})/', $textBody, $matches);
        self::assertArrayHasKey(1, $matches);

        return $matches[1];
    }

    private function extractShortCode(Email $email): string
    {
        $textBody = (string) $email->getTextBody();
        preg_match('/6-stelligen Bestaetigungscode.*?:\s*([0-9]{6})/', $textBody, $matches);
        self::assertArrayHasKey(1, $matches);

        return $matches[1];
    }

    /**
     * @return array<string, RoleEntity>
     */
    private function seedDefaultRoles(\DateTimeImmutable $now): array
    {
        $roles = [];
        foreach (PermissionCatalog::defaultRoles() as $roleData) {
            $role = new RoleEntity(
                id: $roleData['id'],
                name: $roleData['name'],
                description: $roleData['description'],
                permissions: $roleData['permissions'],
                isSystem: $roleData['isSystem'],
                now: $now,
            );
            $this->entityManager->persist($role);
            $roles[$role->getId()] = $role;
        }

        return $roles;
    }

    private function makeUser(
        string $username,
        RoleEntity $role,
        bool $isSuperadmin,
        string $plainPassword,
    ): UserEntity {
        $user = new UserEntity(
            id: Uuid::v4()->toRfc4122(),
            username: $username,
            usernameNormalized: Username::normalize($username),
            email: $username.'@example.test',
            passwordHash: '$2y$04$abcdefghijklmnopqrstuuABCDEFGHIJKLMNOPQRSTUVWXYZ01234',
            role: $role,
            directPermissions: [],
            isSuperadmin: $isSuperadmin,
            isActive: true,
            mustChangePassword: false,
            now: $this->clock->now(),
        );

        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $hashed = $hasher->hashPassword(SecurityUser::fromEntity($user), $plainPassword);
        $user->changePasswordHash($hashed, false, $this->clock->now());

        return $user;
    }

    /**
     * @param list<string> $forbiddenStrings
     */
    private function assertNoRawPiiInAuditLogs(array $forbiddenStrings): void
    {
        $logs = $this->entityManager->getRepository(AuditLogEntity::class)->findAll();
        foreach ($logs as $log) {
            $encoded = json_encode($log->getContextJson(), JSON_THROW_ON_ERROR);
            foreach ($forbiddenStrings as $forbidden) {
                self::assertStringNotContainsString(
                    $forbidden,
                    $encoded,
                    sprintf('Audit entry "%s" leaked PII "%s".', $log->getAction(), $forbidden),
                );
            }
        }
    }
}
