<?php

declare(strict_types=1);

namespace App\Tests\Functional\System;

use App\Contracts\Audit\AuditActor;
use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Identity\Domain\PermissionCatalog;
use App\Identity\Domain\TotpGenerator;
use App\Identity\Domain\Username;
use App\Identity\Infrastructure\Persistence\Entity\RoleEntity;
use App\Identity\Infrastructure\Persistence\Entity\UserEntity;
use App\Identity\Infrastructure\Security\SecurityUser;
use App\System\Infrastructure\Persistence\Entity\AuditLogEntity;
use App\Tests\Functional\DatabaseWebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

final class Phase2BAuditLogWorkflowTest extends DatabaseWebTestCase
{
    public function testIdentityWorkflowsAreAuditedWithSnapshotsAndRedactedSecrets(): void
    {
        $roles = $this->seedDefaultRoles();
        $superadmin = $this->createUser('audit-super', $roles[PermissionCatalog::ROLE_ADMIN_ID], 'SuperAuditPass123!', true);
        $this->entityManager->flush();

        $totpSecret = $this->enableTotpForUser($superadmin);

        // 1. Failed login must be audited as anonymous without leaking the password.
        $loginCrawler = $this->client->request('GET', '/login');
        $loginCsrf = (string) $loginCrawler->filter('input[name="_csrf_token"]')->attr('value');
        $this->client->request('POST', '/login', [
            '_username' => 'audit-super',
            '_password' => 'WrongPasswordMustNeverLeak999!',
            '_csrf_token' => $loginCsrf,
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect());

        // 2. Successful password login -> pending 2FA -> failed TOTP -> successful TOTP.
        $loginCrawler = $this->client->request('GET', '/login');
        $loginCsrf = (string) $loginCrawler->filter('input[name="_csrf_token"]')->attr('value');
        $this->client->request('POST', '/login', [
            '_username' => 'audit-super',
            '_password' => 'SuperAuditPass123!',
            '_csrf_token' => $loginCsrf,
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        $twoFactorCrawler = $this->client->followRedirect();
        self::assertSame('/login/2fa', $this->client->getRequest()->getPathInfo());

        $twoFactorCsrf = (string) $twoFactorCrawler->filter('input[name="_token"]')->attr('value');
        $this->client->request('POST', '/login/2fa', [
            '_token' => $twoFactorCsrf,
            'code' => '000000',
        ]);
        self::assertSame(422, $this->client->getResponse()->getStatusCode());

        $validCode = TotpGenerator::codeForSlice(
            $totpSecret,
            TotpGenerator::currentSlice($this->clock->now()->getTimestamp()),
        );
        $twoFactorCrawler = $this->client->request('GET', '/login/2fa');
        $twoFactorCsrf = (string) $twoFactorCrawler->filter('input[name="_token"]')->attr('value');
        $this->client->request('POST', '/login/2fa', [
            '_token' => $twoFactorCsrf,
            'code' => $validCode,
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        $this->client->followRedirect();

        // 3. Step-up failed then step-up succeeded.
        $stepUpCrawler = $this->client->request('GET', '/account/step-up?return_to=/users');
        $stepUpCsrf = (string) $stepUpCrawler->filter('input[name="_token"]')->attr('value');
        $this->client->request('POST', '/account/step-up', [
            '_token' => $stepUpCsrf,
            'return_to' => '/users',
            'password' => 'WrongStepUpSecret777!',
        ]);
        self::assertSame(422, $this->client->getResponse()->getStatusCode());

        $this->verifyStepUp('SuperAuditPass123!', '/users');

        // 4. Create, deactivate/update, reset password, and delete a staff user.
        $usersCrawler = $this->client->request('GET', '/users');
        $userSaveCsrf = (string) $usersCrawler->filter('[data-row-dialog-target="user-form-dialog"]')->first()->attr('data-row-csrf');
        $this->client->request('POST', '/users/save', [
            '_token' => $userSaveCsrf,
            'username' => 'temp-staff',
            'email' => 'temp-staff@example.test',
            'role_id' => PermissionCatalog::ROLE_SUPPORT_ID,
            'password' => 'TempStaffSecret123!',
            'is_active' => '1',
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        $this->client->followRedirect();

        $this->entityManager->clear();
        /** @var UserEntity|null $createdUser */
        $createdUser = $this->entityManager->getRepository(UserEntity::class)->findOneBy(['usernameNormalized' => 'temp-staff']);
        self::assertNotNull($createdUser);
        $createdUserId = $createdUser->getId();

        $usersCrawler = $this->client->request('GET', '/users');
        $userSaveCsrf = (string) $usersCrawler->filter('[data-row-dialog-target="user-form-dialog"]')->first()->attr('data-row-csrf');
        $this->client->request('POST', '/users/save', [
            '_token' => $userSaveCsrf,
            'id' => $createdUserId,
            'username' => 'temp-staff',
            'email' => 'temp-staff@example.test',
            'role_id' => PermissionCatalog::ROLE_SUPPORT_ID,
            'is_active' => '0',
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        $this->client->followRedirect();

        $usersCrawler = $this->client->request('GET', '/users');
        $pwResetCsrf = (string) $usersCrawler
            ->filter(sprintf('[data-row-action="/users/%s/password"]', $createdUserId))
            ->first()
            ->attr('data-row-csrf');
        $this->client->request('POST', sprintf('/users/%s/password', $createdUserId), [
            '_token' => $pwResetCsrf,
            'new_password' => 'ResetStaffSecret456!',
            'must_change_password' => '1',
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        $this->client->followRedirect();

        $usersCrawler = $this->client->request('GET', '/users');
        $deleteCsrf = (string) $usersCrawler
            ->filter(sprintf('[data-row-action="/users/%s/delete"]', $createdUserId))
            ->first()
            ->attr('data-row-csrf');
        $this->client->request('POST', sprintf('/users/%s/delete', $createdUserId), [
            '_token' => $deleteCsrf,
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        $this->client->followRedirect();

        // 5. Create, update, and delete a custom role.
        $rolesCrawler = $this->client->request('GET', '/roles');
        $roleSaveCsrf = (string) $rolesCrawler->filter('[data-row-dialog-target="role-form-dialog"]')->first()->attr('data-row-csrf');
        $this->client->request('POST', '/roles/save', [
            '_token' => $roleSaveCsrf,
            'name' => 'Audit Testrolle',
            'description' => 'Temporaer',
            'permissions' => ['admin.access'],
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        $this->client->followRedirect();

        $this->entityManager->clear();
        /** @var RoleEntity|null $createdRole */
        $createdRole = $this->entityManager->getRepository(RoleEntity::class)->findOneBy(['name' => 'Audit Testrolle']);
        self::assertNotNull($createdRole);
        $createdRoleId = $createdRole->getId();

        $rolesCrawler = $this->client->request('GET', '/roles');
        $roleSaveCsrf = (string) $rolesCrawler->filter('[data-row-dialog-target="role-form-dialog"]')->first()->attr('data-row-csrf');
        $this->client->request('POST', '/roles/save', [
            '_token' => $roleSaveCsrf,
            'id' => $createdRoleId,
            'name' => 'Audit Testrolle Geaendert',
            'description' => 'Aktualisiert',
            'permissions' => ['admin.access', 'permits.view'],
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        $this->client->followRedirect();

        $rolesCrawler = $this->client->request('GET', '/roles');
        $roleDeleteCsrf = (string) $rolesCrawler
            ->filter(sprintf('[data-row-action="/roles/%s/delete"]', $createdRoleId))
            ->first()
            ->attr('data-row-csrf');
        $this->client->request('POST', sprintf('/roles/%s/delete', $createdRoleId), [
            '_token' => $roleDeleteCsrf,
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        $this->client->followRedirect();

        // 6. Logout via form CSRF.
        $dashCrawler = $this->client->request('GET', '/dashboard');
        $logoutCsrf = (string) $dashCrawler->filter('form[action="/logout"] input[name="_csrf_token"]')->attr('value');
        $this->client->request('POST', '/logout', ['_csrf_token' => $logoutCsrf]);
        self::assertTrue($this->client->getResponse()->isRedirect());

        // 7. Direct redaction check with intentionally sensitive keys.
        /** @var AuditLoggerInterface $auditLogger */
        $auditLogger = static::getContainer()->get(AuditLoggerInterface::class);
        $auditLogger->log(new AuditEntry(
            action: 'security.redaction.probe',
            actor: AuditActor::systemCron('probe'),
            context: [
                'password' => 'PlainSecretA',
                'totp_secret' => 'PlainSecretB',
                'recovery_code' => 'PlainSecretC',
                'csrf_token' => 'PlainSecretD',
                'safe_note' => 'ok',
            ],
        ));

        $this->entityManager->clear();
        /** @var list<AuditLogEntity> $allLogs */
        $allLogs = $this->entityManager->getRepository(AuditLogEntity::class)->findAll();
        $actions = array_map(static fn (AuditLogEntity $log): string => $log->getAction(), $allLogs);

        foreach ([
            'auth.login.failed',
            'auth.login.success',
            'auth.2fa.failed',
            'auth.2fa.success',
            'auth.step_up.failed',
            'auth.step_up.success',
            'user.created',
            'user.updated',
            'user.deactivated',
            'user.password_reset',
            'user.deleted',
            'role.created',
            'role.updated',
            'role.deleted',
            'auth.logout',
            'security.redaction.probe',
        ] as $expectedAction) {
            self::assertContains($expectedAction, $actions, sprintf('Missing expected audit action "%s".', $expectedAction));
        }

        // Verify actor/role snapshot and is_superadmin_event on user.created.
        $userCreatedLog = $this->findFirstByAction($allLogs, 'user.created');
        self::assertNotNull($userCreatedLog);
        self::assertSame('superadmin', $userCreatedLog->getActorType());
        self::assertSame($superadmin->getId(), $userCreatedLog->getActorUserId());
        self::assertSame('audit-super', $userCreatedLog->getActorUsername());
        self::assertSame(PermissionCatalog::ROLE_ADMIN_ID, $userCreatedLog->getActorRoleId());
        self::assertSame($roles[PermissionCatalog::ROLE_ADMIN_ID]->getName(), $userCreatedLog->getActorRoleName());
        self::assertTrue($userCreatedLog->isSuperadminEvent());

        // Verify failed login actor snapshot.
        $failedLoginLog = $this->findFirstByAction($allLogs, 'auth.login.failed');
        self::assertNotNull($failedLoginLog);
        self::assertSame('anonymous', $failedLoginLog->getActorType());
        self::assertFalse($failedLoginLog->isSuperadminEvent());

        // Verify zero leaked passwords/secrets anywhere in audit_logs context_json.
        $rawContexts = $this->entityManager->getConnection()->fetchFirstColumn('SELECT context_json FROM audit_logs');
        $combinedRaw = implode("\n", array_filter($rawContexts, is_string(...)));
        foreach ([
            'WrongPasswordMustNeverLeak999!',
            'SuperAuditPass123!',
            'WrongStepUpSecret777!',
            'TempStaffSecret123!',
            'ResetStaffSecret456!',
            'PlainSecretA',
            'PlainSecretB',
            'PlainSecretC',
            'PlainSecretD',
        ] as $secret) {
            self::assertStringNotContainsString($secret, $combinedRaw, sprintf('Secret "%s" leaked into audit_logs!', $secret));
        }

        $probeLog = $this->findFirstByAction($allLogs, 'security.redaction.probe');
        self::assertNotNull($probeLog);
        self::assertSame('[REDACTED]', $probeLog->getContextJson()['password'] ?? null);
        self::assertSame('[REDACTED]', $probeLog->getContextJson()['totp_secret'] ?? null);
        self::assertSame('[REDACTED]', $probeLog->getContextJson()['recovery_code'] ?? null);
        self::assertSame('[REDACTED]', $probeLog->getContextJson()['csrf_token'] ?? null);
        self::assertSame('ok', $probeLog->getContextJson()['safe_note'] ?? null);
    }

    public function testFailClosedVisibilityAndFilteringForStaffAdminAndSuperadmin(): void
    {
        $roles = $this->seedDefaultRoles();

        $this->createUser('vis-inspector', $roles[PermissionCatalog::ROLE_INSPECTOR_ID], 'InspectorPass123!', false);
        $auditor = $this->createUser(
            'vis-auditor',
            $roles[PermissionCatalog::ROLE_SUPPORT_ID],
            'AuditorPass123!',
            false,
            [PermissionCatalog::SYSTEM_AUDIT_VIEW],
        );
        $wildcardAdmin = $this->createUser(
            'vis-admin',
            $roles[PermissionCatalog::ROLE_ADMIN_ID],
            'WildcardAdminPass123!',
            false,
        );
        $this->createUser(
            'vis-elevated',
            $roles[PermissionCatalog::ROLE_SUPPORT_ID],
            'ElevatedPass123!',
            false,
            [PermissionCatalog::SYSTEM_AUDIT_VIEW, PermissionCatalog::SYSTEM_AUDIT_VIEW_SUPERADMIN],
        );
        $superadmin = $this->createUser('vis-super', $roles[PermissionCatalog::ROLE_ADMIN_ID], 'SuperVisPass123!', true);
        $this->entityManager->flush();

        $wildcardAdminTotp = $this->enableTotpForUser($wildcardAdmin);
        $superadminTotp = $this->enableTotpForUser($superadmin);

        // Seed audit rows at exact UTC timestamps across Europe/Berlin midnight boundary.
        /** @var AuditLoggerInterface $auditLogger */
        $auditLogger = static::getContainer()->get(AuditLoggerInterface::class);

        // 2027-01-01 23:30:00 UTC === 2027-01-02 00:30:00 Europe/Berlin!
        $this->clock->setNow(new \DateTimeImmutable('2027-01-01 23:30:00', new \DateTimeZone('UTC')));
        $auditLogger->log(new AuditEntry(
            action: 'historical.role.event',
            actor: AuditActor::staff(
                userId: '00000000-0000-4000-8000-000000000901',
                username: 'legacy-sachbearbeiter',
                roleId: 'role_historical_deleted',
                roleName: 'Ehemalige Fachrolle',
                isSuperadmin: false,
            ),
            targetType: 'permit',
            targetId: 'PERMIT-2027-001',
            context: ['note' => 'berlin-next-day'],
            ipAddress: '10.0.0.10',
        ));

        // 2027-01-01 12:00:00 UTC === 2027-01-01 13:00:00 Europe/Berlin.
        $this->clock->setNow(new \DateTimeImmutable('2027-01-01 12:00:00', new \DateTimeZone('UTC')));
        $auditLogger->log(new AuditEntry(
            action: 'staff.normal.event',
            actor: AuditActor::staff(
                userId: $auditor->getId(),
                username: 'vis-auditor',
                roleId: PermissionCatalog::ROLE_SUPPORT_ID,
                roleName: 'Sachbearbeitung',
                isSuperadmin: false,
            ),
            targetType: 'user',
            targetId: 'USR-NORMAL-1',
            context: ['info' => 'visible-to-auditor'],
            ipAddress: '10.0.0.11',
        ));

        // Superadmin-only event with unique action and unique role snapshot.
        $auditLogger->log(new AuditEntry(
            action: 'superadmin.exclusive.event',
            actor: AuditActor::staff(
                userId: $superadmin->getId(),
                username: 'vis-super',
                roleId: 'role_superadmin_special',
                roleName: 'Superadmin Sonderrolle',
                isSuperadmin: true,
            ),
            targetType: 'system',
            targetId: 'SYS-SECRET-42',
            context: ['info' => 'superadmin-only'],
            ipAddress: '10.0.0.99',
        ));

        $this->clock->reset();

        // --- 1. Inspector WITHOUT system.audit.view -> 403 and NO sidebar link ---
        $this->loginUserWithMfa('vis-inspector', 'InspectorPass123!');
        $dashCrawler = $this->client->request('GET', '/dashboard');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertCount(0, $dashCrawler->filter('a[href="/system/audit-log"]'));

        $this->client->request('GET', '/system/audit-log');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        // --- 2. Staff WITH system.audit.view ONLY -> fail-closed Superadmin exclusion + no dropdown leaks ---
        $this->restartAndLogin('vis-auditor', 'AuditorPass123!');
        $dashCrawler = $this->client->request('GET', '/dashboard');
        self::assertCount(1, $dashCrawler->filter('a[href="/system/audit-log"]'));

        $crawler = $this->client->request('GET', '/system/audit-log');
        $response = $this->client->getResponse();
        self::assertSame(200, $response->getStatusCode());
        $cacheControl = (string) $response->headers->get('Cache-Control', '');
        self::assertStringContainsString('no-store', $cacheControl);
        self::assertStringContainsString('private', $cacheControl);

        $html = (string) $response->getContent();
        self::assertStringContainsString('staff.normal.event', $html);
        self::assertStringContainsString('historical.role.event', $html);
        self::assertStringNotContainsString('superadmin.exclusive.event', $html);
        self::assertStringNotContainsString('Superadmin Sonderrolle', $html);
        self::assertCount(0, $crawler->filter('input[name="include_superadmin"]'));
        self::assertCount(0, $crawler->filter('#audit-filter-actor-type option[value="superadmin"]'));

        // URL tampering ?include_superadmin=1 MUST fail closed!
        $this->client->request('GET', '/system/audit-log?include_superadmin=1');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $tamperedHtml = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('superadmin.exclusive.event', $tamperedHtml);
        self::assertStringNotContainsString('Superadmin Sonderrolle', $tamperedHtml);

        // Filtering: historical deleted role snapshot, actor_type, action, Europe/Berlin date boundary, search.
        $this->client->request('GET', '/system/audit-log?actor_role_id=role_historical_deleted');
        $roleFilteredHtml = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('historical.role.event', $roleFilteredHtml);
        self::assertStringContainsString('Ehemalige Fachrolle', $roleFilteredHtml);
        self::assertStringNotContainsString('USR-NORMAL-1', $roleFilteredHtml);

        $this->client->request('GET', '/system/audit-log?date_from=2027-01-02&date_to=2027-01-02');
        $dateFilteredHtml = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('PERMIT-2027-001', $dateFilteredHtml);
        self::assertStringNotContainsString('USR-NORMAL-1', $dateFilteredHtml);

        $this->client->request('GET', '/system/audit-log?actor_type=staff&action=staff.normal.event&q=USR-NORMAL-1');
        $combinedHtml = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('USR-NORMAL-1', $combinedHtml);
        self::assertStringNotContainsString('PERMIT-2027-001', $combinedHtml);

        // --- 3. Non-Superadmin role_admin (wildcard *) MUST NOT get Superadmin audit visibility ---
        $this->restartAndLogin('vis-admin', 'WildcardAdminPass123!', $wildcardAdminTotp);
        $this->client->request('GET', '/system/audit-log?include_superadmin=1');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $wildcardHtml = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('superadmin.exclusive.event', $wildcardHtml);

        // --- 4. Staff with direct grant system.audit.view_superadmin ---
        $this->restartAndLogin('vis-elevated', 'ElevatedPass123!');
        $elevatedDefaultCrawler = $this->client->request('GET', '/system/audit-log');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertCount(1, $elevatedDefaultCrawler->filter('input[name="include_superadmin"]'));
        self::assertNull($elevatedDefaultCrawler->filter('input[name="include_superadmin"]')->attr('checked'));
        self::assertStringNotContainsString('superadmin.exclusive.event', (string) $this->client->getResponse()->getContent());

        $this->client->request('GET', '/system/audit-log?include_superadmin=1');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $elevatedEnabledHtml = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('superadmin.exclusive.event', $elevatedEnabledHtml);
        self::assertStringContainsString('Superadmin Sonderrolle', $elevatedEnabledHtml);

        // --- 5. Superadmin: hidden by default, shown ONLY when include_superadmin=1 ---
        $this->restartAndLogin('vis-super', 'SuperVisPass123!', $superadminTotp);
        $superDefaultCrawler = $this->client->request('GET', '/system/audit-log');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertCount(1, $superDefaultCrawler->filter('input[name="include_superadmin"]'));
        self::assertStringNotContainsString('superadmin.exclusive.event', (string) $this->client->getResponse()->getContent());

        $this->client->request('GET', '/system/audit-log?include_superadmin=1');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('superadmin.exclusive.event', (string) $this->client->getResponse()->getContent());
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

    /**
     * @param list<string> $directPermissions
     */
    private function createUser(
        string $username,
        RoleEntity $role,
        string $plainPassword,
        bool $isSuperadmin,
        array $directPermissions = [],
    ): UserEntity {
        $user = new UserEntity(
            id: Uuid::v4()->toRfc4122(),
            username: $username,
            usernameNormalized: Username::normalize($username),
            email: $username.'@example.test',
            passwordHash: '',
            role: $role,
            directPermissions: $directPermissions,
            isSuperadmin: $isSuperadmin,
            isActive: true,
            mustChangePassword: false,
            now: $this->clock->now(),
        );

        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $hashed = $hasher->hashPassword(SecurityUser::fromEntity($user), $plainPassword);
        $user->changePasswordHash($hashed, false, $this->clock->now());

        $this->entityManager->persist($user);

        return $user;
    }

    private function restartAndLogin(string $identifier, string $password, ?string $totpSecret = null): void
    {
        $this->client->restart();
        $this->loginUserWithMfa($identifier, $password, $totpSecret);
    }

    /**
     * @param list<AuditLogEntity> $logs
     */
    private function findFirstByAction(array $logs, string $action): ?AuditLogEntity
    {
        foreach ($logs as $log) {
            if ($log->getAction() === $action) {
                return $log;
            }
        }

        return null;
    }
}
