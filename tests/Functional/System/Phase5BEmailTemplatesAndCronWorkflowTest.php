<?php

declare(strict_types=1);

namespace App\Tests\Functional\System;

use App\Contracts\Audit\AuditActorType;
use App\Contracts\Crypto\BlindIndexInterface;
use App\Identity\Domain\PermissionCatalog;
use App\Identity\Domain\Username;
use App\Identity\Infrastructure\Persistence\Entity\RoleEntity;
use App\Identity\Infrastructure\Persistence\Entity\UserEntity;
use App\Identity\Infrastructure\Security\SecurityUser;
use App\Permit\Domain\PermitBlindIndexContext;
use App\Permit\Domain\PermitLifecycleState;
use App\Permit\Domain\PermitPaymentStatus;
use App\Permit\Domain\VehicleType;
use App\Permit\Infrastructure\Persistence\Entity\PermitEntity;
use App\SharedKernel\Domain\Time\AppTimezone;
use App\System\Infrastructure\Persistence\Entity\AuditLogEntity;
use App\System\Infrastructure\Persistence\Entity\EmailTemplateEntity;
use App\Tests\Functional\DatabaseWebTestCase;
use App\Tests\Support\MutableClock;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

final class Phase5BEmailTemplatesAndCronWorkflowTest extends DatabaseWebTestCase
{
    /** @var array<string, string|null> */
    private array $envBackup = [];

    protected function tearDown(): void
    {
        $this->restoreEnvOverrides();
        parent::tearDown();
    }

    public function testRbacDeniesEmailTemplatesForNonAdminAndHidesSidebarLink(): void
    {
        $now = new \DateTimeImmutable('2026-08-10T10:00:00+02:00');
        $this->clock->setNow($now);
        $roles = $this->seedDefaultRoles($now);

        // Finance user has finance.* but NOT system.settings.manage
        $this->createUser('finance_5b', 'finance5b@example.test', 'FinancePass5B!1', $roles[PermissionCatalog::ROLE_FINANCE_ID], false, $now);
        $this->loginUserWithMfa('finance5b@example.test', 'FinancePass5B!1');

        // Zero visible 403 links in sidebar on /dashboard
        $this->client->request('GET', '/dashboard');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertStringNotContainsString('/system/email-templates', (string) $this->client->getResponse()->getContent());

        // Direct access to index, edit, and reset fails closed with 403
        $this->client->request('GET', '/system/email-templates');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        $this->client->request('GET', '/system/email-templates/payment_reminder/edit');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        $this->client->request('POST', '/system/email-templates/payment_reminder/reset');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    public function testAdminCustomizePreviewOutgoingEmailAndResetWithZeroSstiAndZeroPiiAudit(): void
    {
        $now = new \DateTimeImmutable('2026-08-20T10:00:00+02:00');
        $this->clock->setNow($now);
        $roles = $this->seedDefaultRoles($now);

        $admin = $this->createUser('admin_5b', 'admin5b@example.test', 'AdminPass5B!1', $roles[PermissionCatalog::ROLE_ADMIN_ID], true, $now);
        $secret = $this->enableTotpForUser($admin);
        $this->loginUserWithMfa('admin5b@example.test', 'AdminPass5B!1', $secret);

        // Seed an overdue unpaid permit to verify outgoing email uses DB override immediately
        $overduePermit = $this->createOverdueUnpaidPermit('REM5B001', 'applicant5b@example.test', $now);

        // 1. Index shows all 4 templates with "Standard" badge and sidebar link is present
        $this->client->request('GET', '/system/email-templates');
        $indexResp = $this->client->getResponse();
        self::assertSame(200, $indexResp->getStatusCode());
        self::assertStringContainsString('no-store', (string) $indexResp->headers->get('Cache-Control', ''));
        $indexHtml = (string) $indexResp->getContent();
        self::assertStringContainsString('/system/email-templates/payment_reminder/edit', $indexHtml);
        self::assertStringContainsString('Standard', $indexHtml);

        // Unknown template key returns 404
        $this->client->request('GET', '/system/email-templates/nonexistent_key/edit');
        self::assertSame(404, $this->client->getResponse()->getStatusCode());

        // 2. Open edit form for payment_reminder
        $crawler = $this->client->request('GET', '/system/email-templates/payment_reminder/edit');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $editCsrf = (string) $crawler->filter('form[action="/system/email-templates/payment_reminder/edit"] input[name="_token"]')->attr('value');
        self::assertNotSame('', $editCsrf);

        // 3. Zero-SSTI & validation rejection: Twig tag {% ... %} -> 422, nothing persisted
        $this->client->request('POST', '/system/email-templates/payment_reminder/edit', [
            '_token' => $editCsrf,
            'intent' => 'save',
            'subject_template' => '[{{vereinsname}}] Test {{code}}',
            'body_template' => "Hallo {{name}},\n{% system('id') %}",
        ]);
        self::assertSame(422, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('Steuerzeichen', (string) $this->client->getResponse()->getContent());
        self::assertNull($this->entityManager->find(EmailTemplateEntity::class, 'payment_reminder'));

        // Unknown placeholder {{ unknown_var }} -> 422, nothing persisted
        $this->client->request('POST', '/system/email-templates/payment_reminder/edit', [
            '_token' => $editCsrf,
            'intent' => 'save',
            'subject_template' => '[{{vereinsname}}] Test {{code}}',
            'body_template' => 'Hallo {{ unknown_var }}',
        ]);
        self::assertSame(422, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('Platzhalter', (string) $this->client->getResponse()->getContent());
        self::assertNull($this->entityManager->find(EmailTemplateEntity::class, 'payment_reminder'));

        // Twig comment {# ... #} -> 422, nothing persisted
        $this->client->request('POST', '/system/email-templates/payment_reminder/edit', [
            '_token' => $editCsrf,
            'intent' => 'preview',
            'subject_template' => '[{{vereinsname}}] Test {{code}}',
            'body_template' => 'Hallo {# secret #}',
        ]);
        self::assertSame(422, $this->client->getResponse()->getStatusCode());

        // 4. Safe live preview (intent=preview) with HTML-like input -> auto-escaped, ZERO raw <script>, NOT persisted
        $customSubject = '[{{vereinsname}}] Dringende Erinnerung {{code}}';
        $customBody = "Hallo {{name}},\n\nbitte ueberweisen Sie {{betrag}} mit Referenz {{verwendungszweck}}.\n\nSicherheitstest: <script>alert(1)</script>";

        $this->client->request('POST', '/system/email-templates/payment_reminder/edit', [
            '_token' => $editCsrf,
            'intent' => 'preview',
            'subject_template' => $customSubject,
            'body_template' => $customBody,
        ]);
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $previewHtml = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Dringende Erinnerung ZM42AB12', $previewHtml);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $previewHtml);
        self::assertStringNotContainsString('<script>alert(1)</script>', $previewHtml);
        self::assertNull($this->entityManager->find(EmailTemplateEntity::class, 'payment_reminder'));

        // 5. Save valid customization -> 303 + DB persisted + audited without body/PII
        $this->client->request('POST', '/system/email-templates/payment_reminder/edit', [
            '_token' => $editCsrf,
            'intent' => 'save',
            'subject_template' => $customSubject,
            'body_template' => $customBody,
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());

        $this->entityManager->clear();
        $saved = $this->entityManager->find(EmailTemplateEntity::class, 'payment_reminder');
        self::assertNotNull($saved);
        self::assertSame($customSubject, $saved->getSubjectTemplate());
        self::assertSame($admin->getId(), $saved->getUpdatedByUserId());

        /** @var list<AuditLogEntity> $updateAudits */
        $updateAudits = $this->entityManager->getRepository(AuditLogEntity::class)->findBy(['action' => 'system.email_template.updated']);
        self::assertCount(1, $updateAudits);
        $updateContextJson = json_encode($updateAudits[0]->getContextJson(), JSON_THROW_ON_ERROR);
        self::assertStringContainsString('payment_reminder', $updateContextJson);
        self::assertStringNotContainsString('Dringende Erinnerung', $updateContextJson);
        self::assertStringNotContainsString('applicant5b@example.test', $updateContextJson);

        // 6. Trigger outgoing reminder in Finance -> uses customized DB template & auto-escaped HTML!
        $financeCrawler = $this->client->request('GET', '/finance?year=2026&status=unpaid');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $remindBtn = $financeCrawler->filter(sprintf('button[data-row-action="/finance/permits/%s/remind"]', $overduePermit->getId()));
        self::assertSame(1, $remindBtn->count());
        $remindCsrf = (string) $remindBtn->attr('data-row-csrf');

        $this->client->request('POST', sprintf('/finance/permits/%s/remind', $overduePermit->getId()), [
            '_token' => $remindCsrf,
            'return_year' => '2026',
            'return_status' => 'unpaid',
            'return_page' => '1',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertEmailCount(1);
        $customEmail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $customEmail);
        self::assertStringContainsString('Dringende Erinnerung REM5B001', (string) $customEmail->getSubject());
        self::assertStringContainsString('EFG-REM5B001', (string) $customEmail->getTextBody());
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', (string) $customEmail->getHtmlBody());
        self::assertStringNotContainsString('<script>alert(1)</script>', (string) $customEmail->getHtmlBody());

        // 7. Reset template to default via POST /system/email-templates/payment_reminder/reset
        $editCrawler = $this->client->request('GET', '/system/email-templates/payment_reminder/edit');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $resetCsrf = (string) $editCrawler->filter('form[action="/system/email-templates/payment_reminder/reset"] input[name="_token"]')->attr('value');
        self::assertNotSame('', $resetCsrf);

        $this->client->request('POST', '/system/email-templates/payment_reminder/reset', [
            '_token' => $resetCsrf,
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());

        $this->entityManager->clear();
        self::assertNull($this->entityManager->find(EmailTemplateEntity::class, 'payment_reminder'));

        /** @var list<AuditLogEntity> $resetAudits */
        $resetAudits = $this->entityManager->getRepository(AuditLogEntity::class)->findBy(['action' => 'system.email_template.reset']);
        self::assertCount(1, $resetAudits);
        $resetContextJson = json_encode($resetAudits[0]->getContextJson(), JSON_THROW_ON_ERROR);
        self::assertStringContainsString('payment_reminder', $resetContextJson);
        self::assertStringNotContainsString('applicant5b@example.test', $resetContextJson);

        // 8. Subsequent reminder (force_manual=1) immediately falls back to default catalog template
        $this->client->request('POST', sprintf('/finance/permits/%s/remind', $overduePermit->getId()), [
            '_token' => $remindCsrf,
            'force_manual' => '1',
            'return_year' => '2026',
            'return_status' => 'unpaid',
            'return_page' => '1',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertEmailCount(1);
        $defaultEmail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $defaultEmail);
        self::assertStringContainsString('Zahlungserinnerung fuer Genehmigung REM5B001', (string) $defaultEmail->getSubject());
        self::assertStringNotContainsString('Dringende Erinnerung', (string) $defaultEmail->getSubject());
    }

    public function testCronPaymentRemindersFailClosedCooldownAndAudit(): void
    {
        // GET is rejected with 405
        $this->client->request('GET', '/api/cron/payment-reminders');
        self::assertSame(405, $this->client->getResponse()->getStatusCode());

        // Empty APP_CRON_TOKEN -> fail-closed 403
        $this->client->request('POST', '/api/cron/payment-reminders');
        $emptyResp = $this->client->getResponse();
        self::assertSame(403, $emptyResp->getStatusCode());
        self::assertStringContainsString('no-store', (string) $emptyResp->headers->get('Cache-Control', ''));
        self::assertSame('no-referrer', $emptyResp->headers->get('Referrer-Policy'));

        // Short (<16 chars) APP_CRON_TOKEN -> fail-closed 403
        $this->rebootClientWithEnv(['APP_CRON_TOKEN' => 'short-token-12']);
        $this->client->request('POST', '/api/cron/payment-reminders', [], [], ['HTTP_X_CRON_TOKEN' => 'short-token-12']);
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        // Valid configured token (>= 16 chars)
        $validToken = 'cron-payment-reminders-secret-2027-ok';
        $this->rebootClientWithEnv(['APP_CRON_TOKEN' => $validToken]);
        $now = new \DateTimeImmutable('2026-08-25T09:00:00+02:00');
        $this->clock->setNow($now);

        $this->createOverdueUnpaidPermit('CRON5B01', 'cron.applicant@example.test', $now);

        // Missing header -> 403
        $this->client->request('POST', '/api/cron/payment-reminders');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        // Wrong header -> 403
        $this->client->request('POST', '/api/cron/payment-reminders', [], [], ['HTTP_X_CRON_TOKEN' => 'wrong-token-value-12345678']);
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        // Query param ?token=... explicitly rejected even when valid header is sent!
        $this->client->request('POST', '/api/cron/payment-reminders?token='.$validToken, [], [], ['HTTP_X_CRON_TOKEN' => $validToken]);
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        // Valid X-Cron-Token header succeeds
        $this->client->disableReboot();
        $this->client->request('POST', '/api/cron/payment-reminders', [], [], ['HTTP_X_CRON_TOKEN' => $validToken]);
        $okResp = $this->client->getResponse();
        self::assertSame(200, $okResp->getStatusCode());
        self::assertStringContainsString('no-store', (string) $okResp->headers->get('Cache-Control', ''));
        self::assertSame('no-referrer', $okResp->headers->get('Referrer-Policy'));
        $json = json_decode((string) $okResp->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($json);
        self::assertSame('ok', $json['status'] ?? null);
        self::assertSame(1, $json['sentCount'] ?? null);
        self::assertSame(0, $json['skippedCount'] ?? null);
        self::assertEmailCount(1);

        // Verify AuditActorType::SYSTEM_CRON and zero raw PII in audit entry
        $this->entityManager->clear();
        /** @var list<AuditLogEntity> $cronAudits */
        $cronAudits = $this->entityManager->getRepository(AuditLogEntity::class)->findBy(['action' => 'finance.reminders_batch_sent']);
        self::assertCount(1, $cronAudits);
        self::assertSame(AuditActorType::SYSTEM_CRON->value, $cronAudits[0]->getActorType());
        $auditJson = json_encode($cronAudits[0]->getContextJson(), JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString('cron.applicant@example.test', $auditJson);
        self::assertStringNotContainsString('CRON5B01', $auditJson);

        // Immediate 2nd call respects 7-day cooldown -> sentCount === 0!
        $this->client->request('POST', '/api/cron/payment-reminders', [], [], ['HTTP_X_CRON_TOKEN' => $validToken]);
        $secondResp = $this->client->getResponse();
        self::assertSame(200, $secondResp->getStatusCode());
        $secondJson = json_decode((string) $secondResp->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($secondJson);
        self::assertSame('ok', $secondJson['status'] ?? null);
        self::assertSame(0, $secondJson['sentCount'] ?? null);
        self::assertEmailCount(0);
    }

    public function testCliCommandSupportsDryRunAndSendsDueReminders(): void
    {
        $now = new \DateTimeImmutable('2026-08-26T09:00:00+02:00');
        $this->clock->setNow($now);
        $this->createOverdueUnpaidPermit('CLI5B001', 'cli.applicant@example.test', $now);

        self::assertNotNull(self::$kernel);
        $application = new Application(self::$kernel);
        $command = $application->find('app:finance:send-payment-reminders');
        $tester = new CommandTester($command);

        // Dry-run does not send or mutate
        $exitDry = $tester->execute(['--dry-run' => true]);
        self::assertSame(0, $exitDry);
        self::assertStringContainsString('Dry-Run: 1', $tester->getDisplay());

        // Real run sends 1 reminder and records SYSTEM_CRON audit
        $exitReal = $tester->execute([]);
        self::assertSame(0, $exitReal);
        self::assertStringContainsString('1 versendet', $tester->getDisplay());

        $this->entityManager->clear();
        /** @var list<AuditLogEntity> $audits */
        $audits = $this->entityManager->getRepository(AuditLogEntity::class)->findBy(['action' => 'finance.reminders_batch_sent']);
        self::assertCount(1, $audits);
        self::assertSame(AuditActorType::SYSTEM_CRON->value, $audits[0]->getActorType());

        // Second dry-run shows 0 eligible due to 7-day cooldown
        $exitDryAfter = $tester->execute(['--dry-run' => true]);
        self::assertSame(0, $exitDryAfter);
        self::assertStringContainsString('Dry-Run: 0', $tester->getDisplay());
    }

    /**
     * @return array<string, RoleEntity>
     */
    private function seedDefaultRoles(\DateTimeImmutable $now): array
    {
        $roles = [];
        foreach (PermissionCatalog::defaultRoles() as $roleDef) {
            $role = new RoleEntity(
                id: $roleDef['id'],
                name: $roleDef['name'],
                description: $roleDef['description'],
                permissions: $roleDef['permissions'],
                isSystem: $roleDef['isSystem'],
                now: $now,
            );
            $this->entityManager->persist($role);
            $roles[$role->getId()] = $role;
        }
        $this->entityManager->flush();

        return $roles;
    }

    private function createUser(
        string $username,
        string $email,
        string $plainPassword,
        RoleEntity $role,
        bool $isSuperadmin,
        \DateTimeImmutable $now,
    ): UserEntity {
        $user = new UserEntity(
            id: Uuid::v4()->toRfc4122(),
            username: $username,
            usernameNormalized: Username::normalize($username),
            email: $email,
            passwordHash: 'placeholder',
            role: $role,
            directPermissions: [],
            isSuperadmin: $isSuperadmin,
            isActive: true,
            mustChangePassword: false,
            now: $now,
        );

        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user->changePasswordHash($hasher->hashPassword(SecurityUser::fromEntity($user), $plainPassword), false, $now);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    private function createOverdueUnpaidPermit(string $code, string $email, \DateTimeImmutable $now): PermitEntity
    {
        /** @var BlindIndexInterface $blindIndex */
        $blindIndex = static::getContainer()->get(BlindIndexInterface::class);
        $berlinTz = AppTimezone::default();
        $createdAt = $now->modify('-25 days');
        $validFrom = $createdAt->setTimezone($berlinTz)->setTime(0, 0, 0);
        $validUntil = $validFrom->modify('+6 days');

        $permit = new PermitEntity(
            id: Uuid::v4()->toRfc4122(),
            code: $code,
            lifecycleState: PermitLifecycleState::ACTIVE,
            paymentStatus: PermitPaymentStatus::UNPAID,
            templateKey: 'std_7',
            vehicleType: VehicleType::PKW,
            purpose: 'Anlieferung',
            validFrom: $validFrom,
            validUntil: $validUntil,
            priceCents: 300,
            firstName: 'Klara',
            lastName: 'Muster',
            email: $email,
            phone: null,
            company: null,
            licensePlate: 'B-KM 555',
            internalComment: null,
            plotNumber: '42',
            licensePlateBlindIndex: $blindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, 'BKM555'),
            emailBlindIndex: $blindIndex->compute(PermitBlindIndexContext::EMAIL, $email),
            now: $createdAt,
        );

        $this->entityManager->persist($permit);
        $this->entityManager->flush();

        return $permit;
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
