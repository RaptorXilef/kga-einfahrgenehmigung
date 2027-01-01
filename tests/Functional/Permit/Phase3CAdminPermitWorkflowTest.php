<?php

declare(strict_types=1);

namespace App\Tests\Functional\Permit;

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
use App\Permit\Infrastructure\Persistence\Repository\PermitRepository;
use App\SharedKernel\Domain\EmailAddress;
use App\SharedKernel\Domain\LicensePlate;
use App\SharedKernel\Domain\PlotNumber;
use App\SharedKernel\Domain\Time\AppTimezone;
use App\Tests\Functional\DatabaseWebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

final class Phase3CAdminPermitWorkflowTest extends DatabaseWebTestCase
{
    public function testRbacAndZero403LinksForUnauthorizedAndReadOnlyStaff(): void
    {
        $this->clock->setNow(new \DateTimeImmutable('2026-07-15T10:30:00+02:00'));
        $roles = $this->seedDefaultRoles();

        $noPermitRole = new RoleEntity(
            id: 'role_no_permits',
            name: 'Nur Profil',
            description: 'Kein Genehmigungszugriff',
            permissions: [PermissionCatalog::ADMIN_ACCESS],
            isSystem: false,
            now: $this->clock->now(),
        );
        $this->entityManager->persist($noPermitRole);

        $noPermitUser = $this->createUser('staff_nopermit', $noPermitRole, false, 'NoPermitPass123!');
        $inspectorUser = $this->createUser('staff_inspector', $roles[PermissionCatalog::ROLE_INSPECTOR_ID], false, 'InspectorPass123!');
        $this->entityManager->persist($noPermitUser);
        $this->entityManager->persist($inspectorUser);
        $this->entityManager->flush();

        $permit = $this->seedPermit(
            code: 'EFG3C001',
            plateRaw: 'B-AB 1234',
            plotRaw: '42',
            vehicleType: VehicleType::PKW,
            paymentStatus: PermitPaymentStatus::PAID,
        );

        // 1. Staff without permits.view: 403 on all permit routes and NO permit sidebar/dashboard widgets
        $this->loginUserWithMfa('staff_nopermit', 'NoPermitPass123!', null);

        $dashboardCrawler = $this->client->request('GET', '/dashboard');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertCount(0, $dashboardCrawler->filter('a[href="/permits"]'));
        self::assertCount(0, $dashboardCrawler->filter('a[href="/permits/lookup"]'));
        self::assertCount(0, $dashboardCrawler->filter('[data-dashboard-lookup-form]'));

        foreach (['/permits', '/permits/lookup', '/permits/create', '/permits/'.$permit->getId(), '/permits/'.$permit->getId().'/pdf'] as $forbiddenPath) {
            $this->client->request('GET', $forbiddenPath);
            self::assertSame(403, $this->client->getResponse()->getStatusCode(), 'Expected 403 for '.$forbiddenPath);
        }

        // 2. Staff with permits.view ONLY (role_inspector): read-only views, zero mutation buttons, 403 on mutations & PDF
        $this->client->restart();
        $this->loginUserWithMfa('staff_inspector', 'InspectorPass123!', null);

        $inspectorDashboard = $this->client->request('GET', '/dashboard');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertCount(1, $inspectorDashboard->filter('[data-dashboard-lookup-form]'));
        self::assertCount(0, $inspectorDashboard->filter('a[href="/permits/create"]'));

        $detailCrawler = $this->client->request('GET', '/permits/'.$permit->getId());
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertCount(0, $detailCrawler->filter('a[href="/permits/'.$permit->getId().'/edit"]'));
        self::assertCount(0, $detailCrawler->filter('a[href="/permits/'.$permit->getId().'/pdf"]'));
        self::assertCount(0, $detailCrawler->filter('[data-row-dialog-target="permit-cancel-dialog"]'));
        self::assertCount(0, $detailCrawler->filter('[data-row-dialog-target="permit-anonymize-dialog"]'));
        // Inspector lacks privacy.emails.view -> email must be masked!
        self::assertStringNotContainsString('anna.muster@example.test', (string) $this->client->getResponse()->getContent());
        self::assertStringContainsString('an***r@example.test', (string) $this->client->getResponse()->getContent());

        foreach ([
            ['GET', '/permits/create'],
            ['GET', '/permits/'.$permit->getId().'/edit'],
            ['GET', '/permits/'.$permit->getId().'/pdf'],
            ['POST', '/permits/'.$permit->getId().'/payment'],
            ['POST', '/permits/'.$permit->getId().'/suspend'],
            ['POST', '/permits/'.$permit->getId().'/archive'],
            ['POST', '/permits/'.$permit->getId().'/cancel'],
            ['POST', '/permits/'.$permit->getId().'/anonymize'],
        ] as [$method, $path]) {
            $this->client->request($method, $path);
            self::assertSame(403, $this->client->getResponse()->getStatusCode(), sprintf('Expected 403 for %s %s', $method, $path));
        }
    }

    public function testZeroPiiInUrlQuickSearchAndSessionListSearch(): void
    {
        $this->clock->setNow(new \DateTimeImmutable('2026-07-15T10:30:00+02:00'));
        $roles = $this->seedDefaultRoles();
        $admin = $this->createUser('lookup_admin', $roles[PermissionCatalog::ROLE_ADMIN_ID], true, 'AdminPass1234!');
        $this->entityManager->persist($admin);
        $this->entityManager->flush();

        $totpSecret = $this->enableTotpForUser($admin);
        $this->loginUserWithMfa('lookup_admin', 'AdminPass1234!', $totpSecret);

        $pkw = $this->seedPermit(
            code: 'EFG3C010',
            plateRaw: 'B-AB 1234',
            plotRaw: '42',
            vehicleType: VehicleType::PKW,
            paymentStatus: PermitPaymentStatus::PAID,
        );
        $sharing = $this->seedPermit(
            code: 'EFG3C011',
            plateRaw: null,
            plotRaw: '42',
            vehicleType: VehicleType::SHARING,
            paymentStatus: PermitPaymentStatus::FREE,
            company: 'Miles Mobility',
        );
        $other = $this->seedPermit(
            code: 'EFG3C012',
            plateRaw: 'BAR-XY 99',
            plotRaw: '7',
            vehicleType: VehicleType::PKW,
            paymentStatus: PermitPaymentStatus::UNPAID,
        );

        // 1. Bidirectional POST /permits/lookup: plate -> plot 42 (zero query params!)
        $lookupPage = $this->client->request('GET', '/permits/lookup');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $csrf = (string) $lookupPage->filter('form[data-permit-lookup-form] input[name="_token"]')->attr('value');

        $plateResultCrawler = $this->client->request('POST', '/permits/lookup', [
            '_token' => $csrf,
            'mode' => 'auto',
            'query' => 'bab1234',
        ]);
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame('/permits/lookup', $this->client->getRequest()->getRequestUri());
        $plateHtml = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Parzelle 42', $plateHtml);
        self::assertStringContainsString($pkw->getCode(), $plateHtml);
        self::assertStringNotContainsString($other->getCode(), $plateHtml);

        // 2. Bidirectional POST /permits/lookup: plot 0042 -> B-AB 1234 + Wechselndes Fahrzeug
        $csrf2 = (string) $plateResultCrawler->filter('form[data-permit-lookup-form] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/permits/lookup', [
            '_token' => $csrf2,
            'mode' => 'auto',
            'query' => '0042',
        ]);
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame('/permits/lookup', $this->client->getRequest()->getRequestUri());
        $plotHtml = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('B-AB 1234', $plotHtml);
        self::assertStringContainsString('Wechselndes Fahrzeug', $plotHtml);
        self::assertStringContainsString($pkw->getCode(), $plotHtml);
        self::assertStringContainsString($sharing->getCode(), $plotHtml);
        self::assertStringNotContainsString($other->getCode(), $plotHtml);

        // 3. Invalid input returns graceful inline message on HTTP 200 (never 500)
        $this->client->request('POST', '/permits/lookup', [
            '_token' => $csrf2,
            'mode' => 'plate',
            'query' => '!!!',
        ]);
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('Ungueltiges Kennzeichen', (string) $this->client->getResponse()->getContent());

        // 4. Invalid CSRF rejected without leaking PII in redirect URL
        $this->client->request('POST', '/permits/lookup', [
            '_token' => 'invalid-token',
            'mode' => 'plate',
            'query' => 'B-AB 1234',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        $lookupRedirectLocation = (string) $this->client->getResponse()->headers->get('Location', '');
        self::assertSame('/permits/lookup', $lookupRedirectLocation);

        // 5. POST /permits/search stores PII search in session and redirects 303 with ZERO PII in Location!
        $listCrawler = $this->client->request('GET', '/permits?lifecycle_state=active');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $listCsrf = (string) $listCrawler->filter('form[data-permit-list-search-form] input[name="_token"]')->attr('value');

        $this->client->request('POST', '/permits/search', [
            '_token' => $listCsrf,
            'lifecycle_state' => 'active',
            'query' => 'BAR-XY 99',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        $searchLocation = (string) $this->client->getResponse()->headers->get('Location', '');
        self::assertStringContainsString('/permits', $searchLocation);
        self::assertStringContainsString('lifecycle_state=active', $searchLocation);
        self::assertStringNotContainsString('BAR', $searchLocation);
        self::assertStringNotContainsString('99', $searchLocation);

        $filteredCrawler = $this->client->followRedirect();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $filteredHtml = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString($other->getCode(), $filteredHtml);
        self::assertStringNotContainsString($pkw->getCode(), $filteredHtml);

        // Reset session search via POST clear=1
        $resetCsrf = (string) $filteredCrawler->filter('form[data-permit-list-search-form] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/permits/search', [
            '_token' => $resetCsrf,
            'lifecycle_state' => 'active',
            'clear' => '1',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        $this->client->followRedirect();
        $resetHtml = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString($pkw->getCode(), $resetHtml);
        self::assertStringContainsString($other->getCode(), $resetHtml);
    }

    public function testFullAdminLifecycleStepUpEncryptionAuditAndAnonymization(): void
    {
        $this->clock->setNow(new \DateTimeImmutable('2026-07-15T10:30:00+02:00'));
        $roles = $this->seedDefaultRoles();
        $admin = $this->createUser('lifecycle_admin', $roles[PermissionCatalog::ROLE_ADMIN_ID], true, 'AdminPass1234!');
        $this->entityManager->persist($admin);
        $this->entityManager->flush();

        $totpSecret = $this->enableTotpForUser($admin);
        $this->loginUserWithMfa('lifecycle_admin', 'AdminPass1234!', $totpSecret);

        $conn = $this->entityManager->getConnection();

        // 1. Manual create internal template std_klause with PKW plate
        $createPage = $this->client->request('GET', '/permits/create');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $createCsrf = (string) $createPage->filter('form[data-permit-apply-form] input[name="_token"]')->attr('value');

        $this->client->request('POST', '/permits/create', [
            '_token' => $createCsrf,
            'template_key' => 'std_klause',
            'vehicle_type' => 'pkw',
            'purpose' => 'liefer',
            'valid_from' => '2026-07-15',
            'valid_until' => '2026-07-20',
            'plot_number' => '88',
            'license_plate' => 'bkl888',
            'first_name' => 'Klara',
            'last_name' => 'Klause',
            'email' => 'klara.klause@example.test',
            'phone' => '+49 30 998877',
            'price_euro' => '12,50',
            'initial_payment_status' => 'unpaid',
            'internal_comment' => 'Vorstandsfreigabe',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        $detailLocation = (string) $this->client->getResponse()->headers->get('Location', '');
        self::assertMatchesRegularExpression('#^/permits/[0-9a-f-]+$#', $detailLocation);
        $permitId = basename($detailLocation);

        // Verify encrypted storage at rest + blind index computed + zero PII in audit log!
        $rawRow = $conn->fetchAssociative('SELECT * FROM permits WHERE id = :id', ['id' => $permitId]);
        self::assertIsArray($rawRow);
        self::assertSame('std_klause', $rawRow['template_key']);
        self::assertSame(1250, (int) $rawRow['price_cents']);
        self::assertSame('88', $rawRow['plot_number']);
        self::assertNotNull($rawRow['license_plate_blind_index']);
        self::assertNotNull($rawRow['email_blind_index']);
        self::assertStringNotContainsString('Klara', (string) $rawRow['first_name']);
        self::assertStringNotContainsString('klara.klause@example.test', (string) $rawRow['email']);
        self::assertStringNotContainsString('B-KL', (string) $rawRow['license_plate']);

        $auditCreateContext = (string) $conn->fetchOne(
            'SELECT context_json FROM audit_logs WHERE action = :action AND target_id = :id ORDER BY occurred_at DESC LIMIT 1',
            ['action' => 'permit.created_manual', 'id' => $permitId],
        );
        self::assertStringContainsString('std_klause', $auditCreateContext);
        self::assertStringNotContainsString('klara', strtolower($auditCreateContext));
        self::assertStringNotContainsString('b-kl', strtolower($auditCreateContext));
        self::assertStringNotContainsString('998877', $auditCreateContext);

        // 2. Manual create sharing permit with NULL plate (zero '---' placeholder!)
        $createPage2 = $this->client->request('GET', '/permits/create');
        $createCsrf2 = (string) $createPage2->filter('form[data-permit-apply-form] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/permits/create', [
            '_token' => $createCsrf2,
            'template_key' => 'std_7',
            'vehicle_type' => 'sharing',
            'purpose' => 'privat',
            'valid_from' => '2026-07-15',
            'plot_number' => '88',
            'license_plate' => '',
            'company' => 'ShareNow',
            'first_name' => 'Sabine',
            'last_name' => 'Sharing',
            'email' => '',
            'initial_payment_status' => 'paid',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        $sharingId = basename((string) $this->client->getResponse()->headers->get('Location', ''));
        $rawSharing = $conn->fetchAssociative('SELECT license_plate, license_plate_blind_index, email, payment_status, paid_at FROM permits WHERE id = :id', ['id' => $sharingId]);
        self::assertIsArray($rawSharing);
        self::assertNull($rawSharing['license_plate']);
        self::assertNull($rawSharing['license_plate_blind_index']);
        self::assertNull($rawSharing['email']);
        self::assertSame('paid', $rawSharing['payment_status']);
        self::assertNotNull($rawSharing['paid_at']);

        // 3. Edit plate -> blind index MUST update immediately so old plate stops matching and new plate matches!
        $editPage = $this->client->request('GET', '/permits/'.$permitId.'/edit');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $editCsrf = (string) $editPage->filter('form[data-permit-apply-form] input[name="_token"]')->attr('value');

        $this->client->request('POST', '/permits/'.$permitId.'/edit', [
            '_token' => $editCsrf,
            'template_key' => 'std_klause',
            'vehicle_type' => 'pkw',
            'purpose' => 'liefer',
            'valid_from' => '2026-07-15',
            'valid_until' => '2026-07-22',
            'plot_number' => '88',
            'license_plate' => 'B-NE 777',
            'first_name' => 'Klara',
            'last_name' => 'Klause',
            'email' => 'klara.klause@example.test',
            'phone' => '+49 30 998877',
            'price_euro' => '12,50',
            'internal_comment' => 'Kennzeichen geaendert',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());

        $lookupPage = $this->client->request('GET', '/permits/lookup');
        $lookupCsrf = (string) $lookupPage->filter('form[data-permit-lookup-form] input[name="_token"]')->attr('value');

        $this->client->request('POST', '/permits/lookup', ['_token' => $lookupCsrf, 'mode' => 'plate', 'query' => 'B-KL 888']);
        self::assertStringContainsString('Keine Genehmigungen', (string) $this->client->getResponse()->getContent());

        $this->client->request('POST', '/permits/lookup', ['_token' => $lookupCsrf, 'mode' => 'plate', 'query' => 'B-NE 777']);
        self::assertStringContainsString('Parzelle 88', (string) $this->client->getResponse()->getContent());

        // 4. Payment update (mark paid -> paid_at via MutableClock, then unpaid -> paid_at cleared)
        $detailCrawler = $this->client->request('GET', '/permits/'.$permitId);
        $paymentCsrf = (string) $detailCrawler->filter('form[action="/permits/'.$permitId.'/payment"] input[name="_token"]')->first()->attr('value');

        $this->client->request('POST', '/permits/'.$permitId.'/payment', [
            '_token' => $paymentCsrf,
            'status' => 'paid',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        $paidPermit = $this->reloadPermit($permitId);
        self::assertSame(PermitPaymentStatus::PAID, $paidPermit->getPaymentStatus());
        self::assertNotNull($paidPermit->getPaidAt());
        self::assertSame('2026-07-15 08:30:00', $paidPermit->getPaidAt()->format('Y-m-d H:i:s'));

        // 5. Suspend (empty reason rejected; non-empty reason succeeds) + unsuspend
        $detailCrawler = $this->client->request('GET', '/permits/'.$permitId);
        $suspendCsrf = (string) $detailCrawler->filter('#permit-suspend-dialog input[name="_token"]')->attr('value');

        $this->client->request('POST', '/permits/'.$permitId.'/suspend', [
            '_token' => $suspendCsrf,
            'reason' => '   ',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertFalse($this->reloadPermit($permitId)->isSuspended());

        $this->client->request('POST', '/permits/'.$permitId.'/suspend', [
            '_token' => $suspendCsrf,
            'reason' => 'Falschparken am Hauptweg',
        ]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertTrue($this->reloadPermit($permitId)->isSuspended());

        $detailCrawler = $this->client->request('GET', '/permits/'.$permitId);
        $unsuspendCsrf = (string) $detailCrawler->filter('form[action="/permits/'.$permitId.'/unsuspend"] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/permits/'.$permitId.'/unsuspend', ['_token' => $unsuspendCsrf]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertFalse($this->reloadPermit($permitId)->isSuspended());

        // 6. Staff PDF download (%PDF-, nosniff, no-store)
        $this->client->request('GET', '/permits/'.$permitId.'/pdf');
        $pdfResponse = $this->client->getResponse();
        self::assertSame(200, $pdfResponse->getStatusCode());
        self::assertSame('application/pdf', $pdfResponse->headers->get('Content-Type'));
        self::assertSame('nosniff', $pdfResponse->headers->get('X-Content-Type-Options'));
        self::assertStringContainsString('no-store', (string) $pdfResponse->headers->get('Cache-Control', ''));
        self::assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());

        // 7. Archive sharing permit
        $sharingDetail = $this->client->request('GET', '/permits/'.$sharingId);
        $archiveCsrf = (string) $sharingDetail->filter('form[action="/permits/'.$sharingId.'/archive"] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/permits/'.$sharingId.'/archive', ['_token' => $archiveCsrf]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame(PermitLifecycleState::ARCHIVED, $this->reloadPermit($sharingId)->getLifecycleState());

        // 8. Destructive cancel & anonymize MUST require Step-Up!
        $detailCrawler = $this->client->request('GET', '/permits/'.$permitId);
        $cancelCsrf = (string) $detailCrawler->filter('#permit-cancel-dialog input[name="_token"]')->attr('value');
        $anonymizeCsrf = (string) $detailCrawler->filter('#permit-anonymize-dialog input[name="_token"]')->attr('value');

        $this->client->request('POST', '/permits/'.$permitId.'/cancel', ['_token' => $cancelCsrf]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        self::assertStringContainsString('/account/step-up', (string) $this->client->getResponse()->headers->get('Location', ''));

        $this->client->request('POST', '/permits/'.$permitId.'/anonymize', ['_token' => $anonymizeCsrf]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        self::assertStringContainsString('/account/step-up', (string) $this->client->getResponse()->headers->get('Location', ''));

        // Complete password Step-Up -> cancel and anonymize succeed!
        $this->verifyStepUp('AdminPass1234!', '/permits/'.$permitId);

        $this->client->request('POST', '/permits/'.$permitId.'/cancel', ['_token' => $cancelCsrf]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame(PermitLifecycleState::CANCELLED, $this->reloadPermit($permitId)->getLifecycleState());

        $this->client->request('POST', '/permits/'.$permitId.'/anonymize', ['_token' => $anonymizeCsrf]);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());

        // Verify GDPR anonymization wiped ALL PII + plot_number + blind indexes in raw DB row!
        $anonymizedRow = $conn->fetchAssociative('SELECT * FROM permits WHERE id = :id', ['id' => $permitId]);
        self::assertIsArray($anonymizedRow);
        self::assertSame(1, (int) $anonymizedRow['is_anonymized']);
        self::assertNotNull($anonymizedRow['anonymized_at']);
        foreach ([
            'first_name',
            'last_name',
            'email',
            'phone',
            'company',
            'license_plate',
            'internal_comment',
            'suspension_reason',
            'plot_number',
            'license_plate_blind_index',
            'email_blind_index',
        ] as $clearedColumn) {
            self::assertNull($anonymizedRow[$clearedColumn], 'Expected NULL after anonymization for column '.$clearedColumn);
        }

        // Lookup for previously active plate now returns 0 matches!
        $this->client->request('POST', '/permits/lookup', ['_token' => $lookupCsrf, 'mode' => 'plate', 'query' => 'B-NE 777']);
        self::assertStringContainsString('Keine Genehmigungen', (string) $this->client->getResponse()->getContent());
    }

    /**
     * @return array<string, RoleEntity>
     */
    private function seedDefaultRoles(): array
    {
        $now = $this->clock->now();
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

    private function createUser(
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
        $user->changePasswordHash($hasher->hashPassword(SecurityUser::fromEntity($user), $plainPassword), false, $this->clock->now());

        return $user;
    }

    private function seedPermit(
        string $code,
        ?string $plateRaw,
        string $plotRaw,
        VehicleType $vehicleType,
        PermitPaymentStatus $paymentStatus,
        ?string $company = null,
    ): PermitEntity {
        /** @var PermitRepository $permitRepo */
        $permitRepo = static::getContainer()->get(PermitRepository::class);
        /** @var BlindIndexInterface $blindIndex */
        $blindIndex = static::getContainer()->get(BlindIndexInterface::class);

        $tz = AppTimezone::default();
        $now = $this->clock->now();
        $plate = $plateRaw !== null ? LicensePlate::fromString($plateRaw) : null;
        $plot = PlotNumber::fromString($plotRaw);
        $email = EmailAddress::fromString('anna.muster@example.test');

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
            priceCents: $paymentStatus === PermitPaymentStatus::FREE ? 0 : 300,
            firstName: 'Anna',
            lastName: 'Muster',
            email: $email->toString(),
            phone: null,
            company: $company,
            licensePlate: $plate?->toDisplay(),
            internalComment: null,
            plotNumber: $plot->toNormalized(),
            licensePlateBlindIndex: $plate !== null ? $blindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, $plate->toNormalized()) : null,
            emailBlindIndex: $blindIndex->compute(PermitBlindIndexContext::EMAIL, $email->toString()),
            now: $now,
        );

        $permitRepo->save($permit);

        return $permit;
    }

    private function reloadPermit(string $permitId): PermitEntity
    {
        /** @var PermitRepository $repo */
        $repo = static::getContainer()->get(PermitRepository::class);
        $permit = $repo->find($permitId);
        self::assertInstanceOf(PermitEntity::class, $permit);

        return $permit;
    }
}
