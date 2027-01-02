<?php

declare(strict_types=1);

namespace App\Tests\Functional\Finance;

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
use App\SharedKernel\Domain\EmailAddress;
use App\SharedKernel\Domain\LicensePlate;
use App\SharedKernel\Domain\PlotNumber;
use App\SharedKernel\Domain\Time\AppTimezone;
use App\System\Infrastructure\Persistence\Entity\AuditLogEntity;
use App\Tests\Functional\DatabaseWebTestCase;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

final class Phase5AFinanceAndAnalyticsWorkflowTest extends DatabaseWebTestCase
{
    public function testRbacFailClosedZero403LinksAndPrivacyMasking(): void
    {
        $now = new \DateTimeImmutable('2027-01-02 10:00:00', new \DateTimeZone('UTC'));
        $this->clock->setNow($now);

        $roles = $this->seedDefaultRoles();

        $this->createUser('inspector_fin', $roles[PermissionCatalog::ROLE_INSPECTOR_ID], 'InspectorPass!2027', false);
        $this->createUser('support_fin', $roles[PermissionCatalog::ROLE_SUPPORT_ID], 'SupportPass!2027', false);

        // Custom role: finance.view + finance.export + privacy.finance.view WITHOUT privacy.emails.view
        $noEmailRole = new RoleEntity(
            id: 'role_finance_masked_mail',
            name: 'Kasse ohne E-Mail',
            description: 'Finance without email visibility',
            permissions: [
                PermissionCatalog::ADMIN_ACCESS,
                PermissionCatalog::FINANCE_VIEW,
                PermissionCatalog::FINANCE_EXPORT,
                PermissionCatalog::PRIVACY_FINANCE_VIEW,
                PermissionCatalog::STATS_VIEW,
                PermissionCatalog::STATS_CHARTS,
            ],
            isSystem: false,
            now: $now,
        );
        $this->entityManager->persist($noEmailRole);
        $this->createUser('finance_nomail', $noEmailRole, 'NoMailPass!2027', false);

        $permit = $this->persistPermit(
            code: 'FIN5A001',
            paymentStatus: PermitPaymentStatus::UNPAID,
            priceCents: 1500,
            email: 'vertraulich.antrag@example.test',
            firstName: 'Marta',
            lastName: 'Geheim',
            createdAtUtc: new \DateTimeImmutable('2026-12-01 10:00:00', new \DateTimeZone('UTC')),
            paidAtUtc: null,
        );
        $this->entityManager->flush();

        // 1. Inspector without finance permission: NO sidebar link + 403 on all /finance endpoints
        $this->loginUserWithMfa('inspector_fin', 'InspectorPass!2027');
        $dashboard = $this->client->request('GET', '/dashboard');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame(0, $dashboard->filter('a[href="/finance"]')->count(), 'Inspector must not see /finance link.');

        $this->client->request('GET', '/finance');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        $this->client->request('POST', '/finance/export/csv');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        $this->client->request('POST', '/finance/permits/'.$permit->getId().'/mark-paid');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        $this->client->request('POST', '/finance/permits/'.$permit->getId().'/remind');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        $this->client->request('POST', '/finance/reminders/send-due');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        // 2. Support role: finance.view WITHOUT privacy.finance.view -> masked *** amounts, no CSV export button, 403 on export
        $this->client->restart();
        $this->loginUserWithMfa('support_fin', 'SupportPass!2027');
        $supportFinance = $this->client->request('GET', '/finance');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame('***', trim($supportFinance->filter('[data-finance-kpi="year-revenue"]')->text()));
        self::assertSame('***', trim($supportFinance->filter('[data-finance-kpi="unpaid-total"]')->text()));
        self::assertSame(0, $supportFinance->filter('form[action="/finance/export/csv"]')->count());
        self::assertSame(0, $supportFinance->filter('svg[data-chart="monthly"]')->count());

        $this->client->request('POST', '/finance/export/csv');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        // 3. Finance user WITHOUT privacy.emails.view -> emails masked in both /finance HTML and CSV export!
        $this->client->restart();
        $this->loginUserWithMfa('finance_nomail', 'NoMailPass!2027');
        $maskedView = $this->client->request('GET', '/finance?status=unpaid');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('vertraulich.antrag@example.test', $html);
        self::assertStringContainsString('v***@example.test', $html);

        $exportCsrf = (string) $maskedView->filter('form[action="/finance/export/csv"] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/finance/export/csv', [
            '_token' => $exportCsrf,
            'year' => '2027',
            'scope' => 'unpaid',
        ]);
        $csvResponse = $this->client->getResponse();
        self::assertSame(200, $csvResponse->getStatusCode());
        $csvBody = (string) $csvResponse->getContent();
        self::assertStringNotContainsString('vertraulich.antrag@example.test', $csvBody);
        self::assertStringContainsString('v***@example.test', $csvBody);
    }

    public function testYearRolloverAnalyticsAndSvgChartsPreserveBerlinBucketsAndAnonymizedRevenue(): void
    {
        $now = new \DateTimeImmutable('2027-01-02 10:00:00', new \DateTimeZone('UTC'));
        $this->clock->setNow($now);

        $roles = $this->seedDefaultRoles();
        $admin = $this->createUser('admin_rollover', $roles[PermissionCatalog::ROLE_ADMIN_ID], 'AdminPass!2027', true);
        $totpSecret = $this->enableTotpForUser($admin);

        // Dec 31 2026 22:30 UTC == Dec 31 2026 23:30 CET -> MUST appear in 2026-12!
        $this->persistPermit(
            code: 'ROLL2612',
            paymentStatus: PermitPaymentStatus::PAID,
            priceCents: 300,
            email: 'dec2026@example.test',
            firstName: 'Sylvester',
            lastName: 'Altjahr',
            createdAtUtc: new \DateTimeImmutable('2026-12-30 10:00:00', new \DateTimeZone('UTC')),
            paidAtUtc: new \DateTimeImmutable('2026-12-31 22:30:00', new \DateTimeZone('UTC')),
        );

        // Dec 31 2026 23:15 UTC == Jan 01 2027 00:15 CET -> MUST appear in 2027-01!
        $this->persistPermit(
            code: 'ROLL2701',
            paymentStatus: PermitPaymentStatus::PAID,
            priceCents: 500,
            email: 'jan2027@example.test',
            firstName: 'Neujahr',
            lastName: 'Start',
            createdAtUtc: new \DateTimeImmutable('2026-12-31 23:05:00', new \DateTimeZone('UTC')),
            paidAtUtc: new \DateTimeImmutable('2026-12-31 23:15:00', new \DateTimeZone('UTC')),
        );

        // GDPR-anonymized paid permit in June 2026 -> revenue MUST still be counted!
        $anonPermit = $this->persistPermit(
            code: 'ANON2606',
            paymentStatus: PermitPaymentStatus::PAID,
            priceCents: 1000,
            email: 'anon@example.test',
            firstName: 'Anon',
            lastName: 'Person',
            createdAtUtc: new \DateTimeImmutable('2026-06-01 10:00:00', new \DateTimeZone('UTC')),
            paidAtUtc: new \DateTimeImmutable('2026-06-15 10:00:00', new \DateTimeZone('UTC')),
        );
        $anonPermit->applyAnonymization(new \DateTimeImmutable('2026-11-01 10:00:00', new \DateTimeZone('UTC')));
        $this->entityManager->flush();

        $this->loginUserWithMfa('admin_rollover', 'AdminPass!2027', $totpSecret);

        // Check 2026: total = 13,00 EUR (10,00 EUR Jun + 3,00 EUR Dez), 2027-01 NOT included!
        $crawler2026 = $this->client->request('GET', '/finance?year=2026&status=paid');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control', ''));
        self::assertSame(1, $crawler2026->filter('svg.revenue-chart-svg[data-chart="monthly"]')->count());
        self::assertSame(1, $crawler2026->filter('svg.revenue-chart-svg[data-chart="yearly"]')->count());
        self::assertSame('13,00 EUR', trim($crawler2026->filter('[data-finance-kpi="year-revenue"]')->text()));
        self::assertStringContainsString('3,00 EUR', $crawler2026->filter('tr[data-month-key="2026-12"]')->text());
        self::assertStringContainsString('10,00 EUR', $crawler2026->filter('tr[data-month-key="2026-06"]')->text());
        self::assertStringContainsString('0,00 EUR', $crawler2026->filter('tr[data-month-key="2026-01"]')->text());

        // Check 2027: total = 5,00 EUR strictly in 2027-01!
        $crawler2027 = $this->client->request('GET', '/finance?year=2027&status=paid');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame('5,00 EUR', trim($crawler2027->filter('[data-finance-kpi="year-revenue"]')->text()));
        self::assertStringContainsString('5,00 EUR', $crawler2027->filter('tr[data-month-key="2027-01"]')->text());
        self::assertStringContainsString('0,00 EUR', $crawler2027->filter('tr[data-month-key="2027-12"]')->text());
    }

    public function testMarkPaidRemindersCooldownOverrideBatchAndSanitizedCsvExport(): void
    {
        $now = new \DateTimeImmutable('2027-01-15 10:00:00', new \DateTimeZone('UTC'));
        $this->clock->setNow($now);

        $roles = $this->seedDefaultRoles();
        $admin = $this->createUser('admin_workflow', $roles[PermissionCatalog::ROLE_ADMIN_ID], 'AdminPass!2027', true);
        $totpSecret = $this->enableTotpForUser($admin);

        // Permit 1: unpaid permit to mark paid with custom Berlin date 2026-12-31 + confirmation email + formula payload in name
        $markPaidPermit = $this->persistPermit(
            code: 'PAY5A001',
            paymentStatus: PermitPaymentStatus::UNPAID,
            priceCents: 1500,
            email: 'zahler@example.test',
            firstName: ' =HYPERLINK("http://evil.test","click")',
            lastName: 'Test',
            createdAtUtc: new \DateTimeImmutable('2026-12-10 10:00:00', new \DateTimeZone('UTC')),
            paidAtUtc: null,
        );

        // Permit 2: overdue unpaid permit for single reminder + cooldown + force_manual test
        $remindPermit = $this->persistPermit(
            code: 'REM5A002',
            paymentStatus: PermitPaymentStatus::UNPAID,
            priceCents: 500,
            email: 'mahnung@example.test',
            firstName: 'Erika',
            lastName: 'Faellig',
            createdAtUtc: new \DateTimeImmutable('2026-12-01 10:00:00', new \DateTimeZone('UTC')),
            paidAtUtc: null,
        );

        // Permit 3: overdue unpaid permit eligible for batch reminder
        $this->persistPermit(
            code: 'BAT5A003',
            paymentStatus: PermitPaymentStatus::UNPAID,
            priceCents: 300,
            email: 'batch.due@example.test',
            firstName: 'Otto',
            lastName: 'Batch',
            createdAtUtc: new \DateTimeImmutable('2026-12-05 10:00:00', new \DateTimeZone('UTC')),
            paidAtUtc: null,
        );

        // Permit 4: overdue unpaid but already reminded 2 days ago (within 7-day cooldown -> skipped in batch!)
        $cooldownPermit = $this->persistPermit(
            code: 'COO5A004',
            paymentStatus: PermitPaymentStatus::UNPAID,
            priceCents: 300,
            email: 'cooldown@example.test',
            firstName: 'Klara',
            lastName: 'Cooldown',
            createdAtUtc: new \DateTimeImmutable('2026-12-05 10:00:00', new \DateTimeZone('UTC')),
            paidAtUtc: null,
        );
        $cooldownPermit->recordReminderSent(new \DateTimeImmutable('2027-01-13 10:00:00', new \DateTimeZone('UTC')));

        // Permit 5: anonymized unpaid -> MUST be skipped in batch!
        $anonUnpaidPermit = $this->persistPermit(
            code: 'ANO5A005',
            paymentStatus: PermitPaymentStatus::UNPAID,
            priceCents: 300,
            email: 'anon.unpaid@example.test',
            firstName: 'Anon',
            lastName: 'Unpaid',
            createdAtUtc: new \DateTimeImmutable('2026-12-05 10:00:00', new \DateTimeZone('UTC')),
            paidAtUtc: null,
        );
        $anonUnpaidPermit->applyAnonymization(new \DateTimeImmutable('2027-01-01 10:00:00', new \DateTimeZone('UTC')));

        // Permit 6: paid on 2026-12-31 23:15 UTC (Jan 1 2027 Berlin -> MUST NOT appear in 2026 paid CSV!)
        $this->persistPermit(
            code: 'CSV2701A',
            paymentStatus: PermitPaymentStatus::PAID,
            priceCents: 800,
            email: 'jan2027.csv@example.test',
            firstName: 'Januar',
            lastName: 'Csv',
            createdAtUtc: new \DateTimeImmutable('2026-12-31 23:00:00', new \DateTimeZone('UTC')),
            paidAtUtc: new \DateTimeImmutable('2026-12-31 23:15:00', new \DateTimeZone('UTC')),
        );
        $this->entityManager->flush();

        $this->loginUserWithMfa('admin_workflow', 'AdminPass!2027', $totpSecret);

        $financePage = $this->client->request('GET', '/finance?year=2026&status=unpaid');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        // 1. Mark paid with custom Europe/Berlin date 2026-12-31 + confirmation email
        $markPaidBtn = $financePage->filter(sprintf('button[data-row-action="/finance/permits/%s/mark-paid"]', $markPaidPermit->getId()));
        $markPaidCsrf = (string) $markPaidBtn->attr('data-row-csrf');

        $this->client->request('POST', '/finance/permits/'.$markPaidPermit->getId().'/mark-paid', [
            '_token' => $markPaidCsrf,
            'paid_date' => '2026-12-31',
            'send_email' => '1',
            'return_year' => '2026',
            'return_status' => 'unpaid',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertEmailCount(1);
        $confirmEmail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $confirmEmail);
        self::assertStringContainsString('PAY5A001', (string) $confirmEmail->getSubject());
        self::assertStringContainsString('31.12.2026', (string) $confirmEmail->getTextBody());

        $this->entityManager->clear();
        $reloadedPaid = $this->entityManager->find(PermitEntity::class, $markPaidPermit->getId());
        self::assertInstanceOf(PermitEntity::class, $reloadedPaid);
        self::assertSame(PermitPaymentStatus::PAID, $reloadedPaid->getPaymentStatus());
        self::assertNotNull($reloadedPaid->getPaidAt());
        self::assertSame('2026-12-31', $reloadedPaid->getPaidAt()->setTimezone(AppTimezone::default())->format('Y-m-d'));

        // Verify audit entry contains 0 raw PII
        $this->assertLatestAuditEntryHasNoPii('finance.payment_marked_paid', ['zahler@example.test', 'HYPERLINK']);

        // 2. Single reminder: first succeeds, immediate second blocked by 7-day cooldown, force_manual=1 overrides!
        $remindBtn = $financePage->filter(sprintf('button[data-row-action="/finance/permits/%s/remind"]', $remindPermit->getId()));
        $remindCsrf = (string) $remindBtn->attr('data-row-csrf');

        $this->client->request('POST', '/finance/permits/'.$remindPermit->getId().'/remind', [
            '_token' => $remindCsrf,
            'return_year' => '2027',
            'return_status' => 'unpaid',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertEmailCount(1);
        $reminderEmail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $reminderEmail);
        self::assertStringContainsString('EFG-REM5A002', (string) $reminderEmail->getTextBody());

        // Second immediate reminder WITHOUT force_manual -> blocked by cooldown (0 emails)
        $this->client->request('POST', '/finance/permits/'.$remindPermit->getId().'/remind', [
            '_token' => $remindCsrf,
            'return_year' => '2027',
            'return_status' => 'unpaid',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertEmailCount(0);

        // Third immediate reminder WITH force_manual=1 -> succeeds!
        $this->client->request('POST', '/finance/permits/'.$remindPermit->getId().'/remind', [
            '_token' => $remindCsrf,
            'force_manual' => '1',
            'return_year' => '2027',
            'return_status' => 'unpaid',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertEmailCount(1);
        $this->assertLatestAuditEntryHasNoPii('finance.reminder_sent', ['mahnung@example.test', 'Erika']);

        // 3. Batch reminders: only BAT5A003 is due & outside cooldown (REM5A002 & COO5A004 in cooldown, PAY5A001 paid, ANO5A005 anonymized!)
        $batchCsrf = (string) $financePage->filter('form[action="/finance/reminders/send-due"] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/finance/reminders/send-due', [
            '_token' => $batchCsrf,
            'return_year' => '2027',
            'return_status' => 'unpaid',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertEmailCount(1);
        $batchEmail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $batchEmail);
        self::assertStringContainsString('BAT5A003', (string) $batchEmail->getSubject());
        $this->assertLatestAuditEntryHasNoPii('finance.reminders_batch_sent', ['batch.due@example.test', 'Otto']);

        // 4. CSV Export (2026 paid): UTF-8 BOM, ';', nosniff, no-store, formula neutralized, year-rollover isolated!
        $exportCsrf = (string) $financePage->filter('form[action="/finance/export/csv"] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/finance/export/csv', [
            '_token' => $exportCsrf,
            'year' => '2026',
            'scope' => 'paid',
        ]);
        $csvResponse = $this->client->getResponse();
        self::assertSame(200, $csvResponse->getStatusCode());
        self::assertSame('text/csv; charset=UTF-8', $csvResponse->headers->get('Content-Type'));
        self::assertSame('attachment; filename="kga-finanzen-2026-paid.csv"', $csvResponse->headers->get('Content-Disposition'));
        self::assertSame('nosniff', $csvResponse->headers->get('X-Content-Type-Options'));
        self::assertStringContainsString('no-store', (string) $csvResponse->headers->get('Cache-Control', ''));

        $csvBody = (string) $csvResponse->getContent();
        self::assertStringStartsWith("\xEF\xBB\xBF", $csvBody);
        self::assertStringContainsString('Code;Belegdatum;Zahlungsstatus', $csvBody);
        self::assertStringContainsString('PAY5A001;31.12.2026;Bezahlt;Aktiv;15,00', $csvBody);
        // Formula injection payload MUST be prefixed with single quote!
        self::assertStringContainsString('\' =HYPERLINK(""http://evil.test"",""click"") Test', $csvBody);
        // 2027-01 permit (2026-12-31 23:15 UTC) MUST NOT leak into 2026 paid export!
        self::assertStringNotContainsString('CSV2701A', $csvBody);
        $this->assertLatestAuditEntryHasNoPii('finance.csv_exported', ['zahler@example.test', 'HYPERLINK']);
    }

    /**
     * @param list<string> $forbiddenSubstrings
     */
    private function assertLatestAuditEntryHasNoPii(string $action, array $forbiddenSubstrings): void
    {
        /** @var AuditLogEntity|null $entry */
        $entry = $this->entityManager->getRepository(AuditLogEntity::class)->findOneBy(
            ['action' => $action],
            ['occurredAt' => 'DESC', 'id' => 'DESC'],
        );
        self::assertInstanceOf(AuditLogEntity::class, $entry, sprintf('Expected audit log entry for action "%s".', $action));

        $encoded = json_encode($entry->getContextJson() ?? [], JSON_THROW_ON_ERROR);
        foreach ($forbiddenSubstrings as $forbidden) {
            self::assertStringNotContainsString(
                $forbidden,
                $encoded,
                sprintf('Audit entry "%s" must not contain raw PII "%s".', $action, $forbidden),
            );
        }
    }

    /**
     * @return array<string, RoleEntity>
     */
    private function seedDefaultRoles(): array
    {
        $now = $this->clock->now();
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
            $roles[$roleDef['id']] = $role;
        }

        return $roles;
    }

    private function createUser(
        string $username,
        RoleEntity $role,
        string $plainPassword,
        bool $isSuperadmin,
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
        $user->changePasswordHash($hasher->hashPassword(SecurityUser::fromEntity($user), $plainPassword), false, $this->clock->now());
        $this->entityManager->persist($user);

        return $user;
    }

    private function persistPermit(
        string $code,
        PermitPaymentStatus $paymentStatus,
        int $priceCents,
        string $email,
        string $firstName,
        string $lastName,
        \DateTimeImmutable $createdAtUtc,
        ?\DateTimeImmutable $paidAtUtc,
    ): PermitEntity {
        /** @var BlindIndexInterface $blindIndex */
        $blindIndex = static::getContainer()->get(BlindIndexInterface::class);
        $tz = AppTimezone::default();
        $plate = LicensePlate::fromString('B-FN 501');
        $emailVo = EmailAddress::fromString($email);
        $plot = PlotNumber::fromString('42');

        $permit = new PermitEntity(
            id: Uuid::v4()->toRfc4122(),
            code: $code,
            lifecycleState: PermitLifecycleState::ACTIVE,
            paymentStatus: $paymentStatus,
            templateKey: 'std_7',
            vehicleType: VehicleType::PKW,
            purpose: 'Lieferung',
            validFrom: new \DateTimeImmutable('2026-12-15', $tz),
            validUntil: new \DateTimeImmutable('2026-12-21', $tz),
            priceCents: $priceCents,
            firstName: $firstName,
            lastName: $lastName,
            email: $emailVo->toString(),
            phone: null,
            company: null,
            licensePlate: $plate->toDisplay(),
            internalComment: null,
            plotNumber: $plot->toNormalized(),
            licensePlateBlindIndex: $blindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, $plate->toNormalized()),
            emailBlindIndex: $blindIndex->compute(PermitBlindIndexContext::EMAIL, $emailVo->toString()),
            now: $createdAtUtc,
        );

        if ($paidAtUtc !== null) {
            $permit->markPaid($paidAtUtc);
        }

        $this->entityManager->persist($permit);

        return $permit;
    }
}
