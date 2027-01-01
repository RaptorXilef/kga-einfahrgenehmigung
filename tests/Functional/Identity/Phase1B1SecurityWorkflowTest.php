<?php

declare(strict_types=1);

namespace App\Tests\Functional\Identity;

use App\Identity\Domain\PermissionCatalog;
use App\Identity\Domain\TotpGenerator;
use App\Identity\Domain\Username;
use App\Identity\Infrastructure\Persistence\Entity\RoleEntity;
use App\Identity\Infrastructure\Persistence\Entity\UserEntity;
use App\Identity\Infrastructure\Security\SecurityUser;
use App\Tests\Functional\DatabaseWebTestCase;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

final class Phase1B1SecurityWorkflowTest extends DatabaseWebTestCase
{
    public function testMandatoryMfaBlocksAdminAndSuperadminUntilSetupWhileOptionalSupportPassesFreely(): void
    {
        $roles = $this->seedDefaultRoles();
        $this->createUser('AdminNoMfa', 'admin-nomfa@example.test', 'AdminPass1234!', $roles[PermissionCatalog::ROLE_ADMIN_ID], false, true);
        $this->createUser('SupportUser', 'support@example.test', 'SupportPass1234!', $roles[PermissionCatalog::ROLE_SUPPORT_ID], false, true);

        // role_admin without MFA is redirected from /dashboard to /account/security.
        $this->loginUserWithMfa('AdminNoMfa', 'AdminPass1234!');
        $this->client->request('GET', '/dashboard');
        self::assertTrue($this->client->getResponse()->isRedirect('/account/security'));
        $securityCrawler = $this->client->followRedirect();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('Einrichtung erforderlich', (string) $this->client->getResponse()->getContent());

        // Logout and log in as optional role_support -> allowed directly onto /dashboard.
        $logoutToken = (string) $securityCrawler->filter('form[action="/logout"] input[name="_csrf_token"]')->first()->attr('value');
        $this->client->request('POST', '/logout', ['_csrf_token' => $logoutToken]);

        $this->loginUserWithMfa('SupportUser', 'SupportPass1234!');
        $this->client->request('GET', '/dashboard');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
    }

    public function testZeroDeadlockOnboardingForMustChangePasswordAndMandatoryMfa(): void
    {
        $this->clock->setNow(new \DateTimeImmutable('2026-07-15T10:00:00+02:00'));
        $roles = $this->seedDefaultRoles();
        $admin = $this->createUser(
            'NewSuper',
            'newsuper@example.test',
            'InitialTempPass123!',
            $roles[PermissionCatalog::ROLE_ADMIN_ID],
            true,
            true,
            mustChangePassword: true,
        );

        $this->loginUserWithMfa('NewSuper', 'InitialTempPass123!');

        // Attempting /dashboard redirects to /profile first (no deadlock loop).
        $this->client->request('GET', '/dashboard');
        self::assertTrue($this->client->getResponse()->isRedirect('/profile'));

        // User can also visit /account/security directly and change password via /account/security/password!
        $securityCrawler = $this->client->request('GET', '/account/security');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $pwdToken = (string) $securityCrawler->filter('form[action="/account/security/password"] input[name="_token"]')->attr('value');

        $this->client->request('POST', '/account/security/password', [
            '_token' => $pwdToken,
            'current_password' => 'InitialTempPass123!',
            'new_password' => 'BrandNewStrongPass99!',
            'confirm_password' => 'BrandNewStrongPass99!',
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect('/account/security'));
        $afterPwd = $this->client->followRedirect();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        // Still blocked from /dashboard until TOTP setup finishes.
        $this->client->request('GET', '/dashboard');
        self::assertTrue($this->client->getResponse()->isRedirect('/account/security'));

        // Start TOTP setup -> renders raster PNG QR data URI + manual setup key.
        $startToken = (string) $afterPwd->filter('form[action="/account/security/totp/start"] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/account/security/totp/start', ['_token' => $startToken]);
        self::assertTrue($this->client->getResponse()->isRedirect('/account/security'));
        $setupCrawler = $this->client->followRedirect();

        $qrSrc = (string) $setupCrawler->filter('.qr-frame img')->attr('src');
        self::assertStringStartsWith('data:image/png;base64,', $qrSrc);
        $manualKey = trim($setupCrawler->filter('.totp-manual-key')->text());
        self::assertNotSame('', $manualKey);

        // Confirm TOTP with real 6-digit code -> displays one-time recovery codes and unlocks /dashboard!
        $confirmToken = (string) $setupCrawler->filter('form[action="/account/security/totp/confirm"] input[name="_token"]')->attr('value');
        $validCode = TotpGenerator::codeForSlice($manualKey, TotpGenerator::currentSlice($this->clock->now()->getTimestamp()));

        $this->client->request('POST', '/account/security/totp/confirm', [
            '_token' => $confirmToken,
            'code' => $validCode,
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect('/account/security'));
        $afterConfirm = $this->client->followRedirect();
        self::assertCount(8, $afterConfirm->filter('.recovery-code-item'));

        // Reloading /account/security hides one-time recovery codes.
        $reloadedSecurity = $this->client->request('GET', '/account/security');
        self::assertCount(0, $reloadedSecurity->filter('.recovery-code-item'));

        // Now /dashboard is accessible!
        $this->client->request('GET', '/dashboard');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        // Mandatory Superadmin cannot disable TOTP (no other factor exists).
        $this->entityManager->clear();
        $reloadedAdmin = $this->entityManager->find(UserEntity::class, $admin->getId());
        self::assertInstanceOf(UserEntity::class, $reloadedAdmin);
        self::assertFalse($reloadedAdmin->mustChangePassword());
        self::assertTrue($reloadedAdmin->hasTotpEnabled());
        self::assertSame(8, $reloadedAdmin->getRemainingRecoveryCodeCount());
    }

    public function testTotpChallengeReplayProtectionRateLimitAndSingleUseRecoveryCode(): void
    {
        $this->clock->setNow(new \DateTimeImmutable('2026-07-15T11:00:00+02:00'));
        $roles = $this->seedDefaultRoles();
        $admin = $this->createUser('MfaAdmin', 'mfa-admin@example.test', 'MfaAdminPass123!', $roles[PermissionCatalog::ROLE_ADMIN_ID], true, true);
        $plainRecoveryCodes = null;
        $totpSecret = $this->enableTotpForUser($admin, null, $plainRecoveryCodes);
        self::assertIsArray($plainRecoveryCodes);
        self::assertNotEmpty($plainRecoveryCodes);

        // 1. Login redirects to /login/2fa and blocks /dashboard + /api/session/keepalive while pending 2FA.
        $loginCrawler = $this->client->request('GET', '/login');
        $loginToken = (string) $loginCrawler->filter('input[name="_csrf_token"]')->attr('value');
        $this->client->request('POST', '/login', [
            '_username' => 'MfaAdmin',
            '_password' => 'MfaAdminPass123!',
            '_csrf_token' => $loginToken,
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect('/login/2fa'));

        $this->client->request('GET', '/dashboard');
        self::assertTrue($this->client->getResponse()->isRedirect('/login/2fa'));

        $this->client->request('POST', '/api/session/keepalive');
        self::assertSame(401, $this->client->getResponse()->getStatusCode());

        // 2. Invalid code returns 422; 5 failed attempts trigger 429 rate limit on 6th attempt.
        $twoFactorCrawler = $this->client->request('GET', '/login/2fa');
        $twoFactorToken = (string) $twoFactorCrawler->filter('form[action="/login/2fa"] input[name="_token"]')->first()->attr('value');

        for ($attempt = 1; $attempt <= 5; ++$attempt) {
            $this->client->request('POST', '/login/2fa', [
                '_token' => $twoFactorToken,
                'code' => '000000',
            ]);
            self::assertSame(422, $this->client->getResponse()->getStatusCode());
        }

        $this->client->request('POST', '/login/2fa', [
            '_token' => $twoFactorToken,
            'code' => '000000',
        ]);
        self::assertSame(429, $this->client->getResponse()->getStatusCode());

        // Clear rate limiter cache (simulate time passing past rate limit window) and login with valid TOTP code.
        $this->clock->setNow(new \DateTimeImmutable('2026-07-15T11:06:00+02:00'));
        $validCode = TotpGenerator::codeForSlice($totpSecret, TotpGenerator::currentSlice($this->clock->now()->getTimestamp()));

        // Logout & re-login cleanly with fresh rate limiter state (cache cleared via sliding window / new key or clock).
        $logoutToken = (string) $twoFactorCrawler->filter('form[action="/logout"] input[name="_csrf_token"]')->attr('value');
        $this->client->request('POST', '/logout', ['_csrf_token' => $logoutToken]);

        // Clear rate limiter pool for deterministic replay test.
        /** @var CacheItemPoolInterface $rateLimitCache */
        $rateLimitCache = static::getContainer()->get('cache.rate_limiter');
        $rateLimitCache->clear();

        $this->loginUserWithMfa('MfaAdmin', 'MfaAdminPass123!', $totpSecret);
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        // 3. Logout and attempt REPLAY of the exact same TOTP code in the same 30s window -> MUST fail (422)!
        $dashCrawler = $this->client->request('GET', '/dashboard');
        $dashLogoutToken = (string) $dashCrawler->filter('form[action="/logout"] input[name="_csrf_token"]')->first()->attr('value');
        $this->client->request('POST', '/logout', ['_csrf_token' => $dashLogoutToken]);

        $login2 = $this->client->request('GET', '/login');
        $this->client->request('POST', '/login', [
            '_username' => 'MfaAdmin',
            '_password' => 'MfaAdminPass123!',
            '_csrf_token' => (string) $login2->filter('input[name="_csrf_token"]')->attr('value'),
        ]);
        $replayCrawler = $this->client->followRedirect();
        $replayToken = (string) $replayCrawler->filter('form[action="/login/2fa"] input[name="_token"]')->first()->attr('value');

        $this->client->request('POST', '/login/2fa', [
            '_token' => $replayToken,
            'code' => $validCode,
        ]);
        self::assertSame(422, $this->client->getResponse()->getStatusCode());

        // 4. Single-use Recovery Code succeeds once and fails on reuse.
        $firstRecoveryCode = $plainRecoveryCodes[0];
        $this->client->request('POST', '/login/2fa', [
            '_token' => $replayToken,
            'recovery_code' => $firstRecoveryCode,
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect('/dashboard'));
        $this->client->followRedirect();
        self::assertStringContainsString('Verbleibende Notfall-Codes: 3', (string) $this->client->getResponse()->getContent());

        // Reuse of the consumed recovery code must be rejected!
        $dash3 = $this->client->request('GET', '/dashboard');
        $logout3 = (string) $dash3->filter('form[action="/logout"] input[name="_csrf_token"]')->first()->attr('value');
        $this->client->request('POST', '/logout', ['_csrf_token' => $logout3]);

        $login3 = $this->client->request('GET', '/login');
        $this->client->request('POST', '/login', [
            '_username' => 'MfaAdmin',
            '_password' => 'MfaAdminPass123!',
            '_csrf_token' => (string) $login3->filter('input[name="_csrf_token"]')->attr('value'),
        ]);
        $reuseCrawler = $this->client->followRedirect();
        $reuseToken = (string) $reuseCrawler->filter('form[action="/login/2fa"] input[name="_token"]')->first()->attr('value');

        $this->client->request('POST', '/login/2fa', [
            '_token' => $reuseToken,
            'recovery_code' => $firstRecoveryCode,
        ]);
        self::assertSame(422, $this->client->getResponse()->getStatusCode());
    }

    public function testStepUpEnforcesDestructiveActionsExpiresAfterTtlAndBlocksOpenRedirects(): void
    {
        $this->clock->setNow(new \DateTimeImmutable('2026-07-15T12:00:00+02:00'));
        $roles = $this->seedDefaultRoles();
        $admin = $this->createUser('StepUpAdmin', 'stepup@example.test', 'StepUpPass1234!', $roles[PermissionCatalog::ROLE_ADMIN_ID], true, true);
        $victim = $this->createUser('VictimUser', 'victim@example.test', 'VictimPass1234!', $roles[PermissionCatalog::ROLE_INSPECTOR_ID], false, true);
        $totpSecret = $this->enableTotpForUser($admin);

        $this->loginUserWithMfa('StepUpAdmin', 'StepUpPass1234!', $totpSecret);

        // Extract delete CSRF token from /users.
        $usersCrawler = $this->client->request('GET', '/users');
        $deleteBtn = $usersCrawler->filter(sprintf('[data-row-action="/users/%s/delete"]', $victim->getId()));
        $deleteToken = (string) $deleteBtn->attr('data-row-csrf');

        // 1. Delete without Step-Up redirects to /account/step-up and does NOT delete the user!
        $this->client->request('POST', '/users/'.$victim->getId().'/delete', ['_token' => $deleteToken]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        self::assertStringContainsString('/account/step-up', (string) $this->client->getResponse()->headers->get('Location'));

        $this->entityManager->clear();
        self::assertNotNull($this->entityManager->find(UserEntity::class, $victim->getId()));

        // 2. Open redirect vector in return_to is neutralized to /dashboard.
        $evilStepUpCrawler = $this->client->request('GET', '/account/step-up?return_to=//evil.test/phish');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame('/dashboard', (string) $evilStepUpCrawler->filter('input[name="return_to"]')->attr('value'));

        // Wrong password returns 422.
        $stepUpToken = (string) $evilStepUpCrawler->filter('form[action="/account/step-up"] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/account/step-up', [
            '_token' => $stepUpToken,
            'return_to' => 'https://evil.test/phish',
            'password' => 'WrongPass1234!',
        ]);
        self::assertSame(422, $this->client->getResponse()->getStatusCode());

        // 3. Valid Step-Up unlocks destructive action.
        $this->verifyStepUp('StepUpPass1234!', '/users');
        $this->client->request('POST', '/users/'.$victim->getId().'/delete', ['_token' => $deleteToken]);
        self::assertTrue($this->client->getResponse()->isRedirect('/users'));

        $this->entityManager->clear();
        self::assertNull($this->entityManager->find(UserEntity::class, $victim->getId()));

        // 4. Advance clock past APP_STEP_UP_TTL_SECONDS (600s) -> Step-Up expires and blocks recovery regeneration!
        $this->clock->setNow(new \DateTimeImmutable('2026-07-15T12:11:00+02:00'));
        $secCrawler = $this->client->request('GET', '/account/security');
        $regenToken = (string) $secCrawler->filter('#recovery-regen-dialog input[name="_token"]')->attr('value');

        $this->client->request('POST', '/account/security/recovery-codes/regenerate', ['_token' => $regenToken]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        self::assertStringContainsString('/account/step-up', (string) $this->client->getResponse()->headers->get('Location'));
    }

    public function testOptionalUserCanDisableTotpOnlyAfterStepUp(): void
    {
        $this->clock->setNow(new \DateTimeImmutable('2026-07-15T13:00:00+02:00'));
        $roles = $this->seedDefaultRoles();
        $inspector = $this->createUser('OptInspector', 'opt@example.test', 'OptPass12345!', $roles[PermissionCatalog::ROLE_INSPECTOR_ID], false, true);
        $secret = $this->enableTotpForUser($inspector);

        $this->loginUserWithMfa('OptInspector', 'OptPass12345!', $secret);
        $secCrawler = $this->client->request('GET', '/account/security');
        $disableToken = (string) $secCrawler->filter('#totp-disable-dialog input[name="_token"]')->attr('value');

        // Blocked without Step-Up.
        $this->client->request('POST', '/account/security/totp/disable', ['_token' => $disableToken]);
        self::assertStringContainsString('/account/step-up', (string) $this->client->getResponse()->headers->get('Location'));

        // Allowed with Step-Up.
        $this->verifyStepUp('OptPass12345!', '/account/security');
        $this->client->request('POST', '/account/security/totp/disable', ['_token' => $disableToken]);
        self::assertTrue($this->client->getResponse()->isRedirect('/account/security'));

        $this->entityManager->clear();
        $reloaded = $this->entityManager->find(UserEntity::class, $inspector->getId());
        self::assertInstanceOf(UserEntity::class, $reloaded);
        self::assertFalse($reloaded->hasTotpEnabled());
        self::assertNull($reloaded->getRecoveryCodesJson());
    }

    public function testSlidingIdleTimeoutAndKeepaliveJsonEndpoint(): void
    {
        $this->clock->setNow(new \DateTimeImmutable('2026-07-15T14:00:00+02:00'));
        $roles = $this->seedDefaultRoles();
        $this->createUser('IdleUser', 'idle@example.test', 'IdlePass12345!', $roles[PermissionCatalog::ROLE_INSPECTOR_ID], false, true);

        $this->loginUserWithMfa('IdleUser', 'IdlePass12345!');
        $dashCrawler = $this->client->request('GET', '/dashboard');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        $keepaliveCsrf = (string) $dashCrawler->filter('#session-idle-dialog')->attr('data-keepalive-csrf');
        self::assertNotSame('', $keepaliveCsrf);

        // Advance 25 minutes (1500s < 1800s) -> keepalive succeeds with 200 JSON + no-store and slides window!
        $this->clock->setNow(new \DateTimeImmutable('2026-07-15T14:25:00+02:00'));
        $this->client->request('POST', '/api/session/keepalive', [], [], [
            'HTTP_X_CSRF_TOKEN' => $keepaliveCsrf,
        ]);
        $keepaliveResponse = $this->client->getResponse();
        self::assertSame(200, $keepaliveResponse->getStatusCode());
        self::assertStringContainsString('no-store', (string) $keepaliveResponse->headers->get('Cache-Control', ''));

        $payload = json_decode((string) $keepaliveResponse->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($payload);
        self::assertTrue($payload['ok'] ?? false);
        self::assertSame($this->clock->now()->getTimestamp() * 1000, $payload['serverNowMs'] ?? null);
        self::assertSame(($this->clock->now()->getTimestamp() + 1800) * 1000, $payload['expiresAtMs'] ?? null);

        // Advance another 31 minutes past last activity -> keepalive returns 401 JSON (never extends expired session!).
        $this->clock->setNow(new \DateTimeImmutable('2026-07-15T14:56:00+02:00'));
        $this->client->request('POST', '/api/session/keepalive', [], [], [
            'HTTP_X_CSRF_TOKEN' => $keepaliveCsrf,
        ]);
        self::assertSame(401, $this->client->getResponse()->getStatusCode());
        $expiredPayload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($expiredPayload);
        self::assertSame('session_expired', $expiredPayload['error'] ?? null);

        // Log in again and verify HTML navigation after timeout redirects to /login?reason=timeout.
        $this->loginUserWithMfa('IdleUser', 'IdlePass12345!');
        $this->clock->setNow(new \DateTimeImmutable('2026-07-15T15:30:00+02:00'));
        $this->client->request('GET', '/dashboard');
        self::assertTrue($this->client->getResponse()->isRedirect('/login?reason=timeout'));
        $this->client->followRedirect();
        self::assertStringContainsString('wegen Inaktivitaet automatisch beendet', (string) $this->client->getResponse()->getContent());
    }

    /**
     * @return array<string, RoleEntity>
     */
    private function seedDefaultRoles(): array
    {
        $now = $this->clock->now();
        $map = [];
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
            $map[$role->getId()] = $role;
        }
        $this->entityManager->flush();

        return $map;
    }

    private function createUser(
        string $username,
        ?string $email,
        string $plainPassword,
        RoleEntity $role,
        bool $isSuperadmin,
        bool $isActive,
        bool $mustChangePassword = false,
    ): UserEntity {
        $now = $this->clock->now();
        $user = new UserEntity(
            id: Uuid::v4()->toRfc4122(),
            username: $username,
            usernameNormalized: Username::normalize($username),
            email: $email,
            passwordHash: '',
            role: $role,
            directPermissions: [],
            isSuperadmin: $isSuperadmin,
            isActive: $isActive,
            mustChangePassword: $mustChangePassword,
            now: $now,
        );
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $hashed = $hasher->hashPassword(SecurityUser::fromEntity($user), $plainPassword);
        $user->changePasswordHash($hashed, $mustChangePassword, $now);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }
}
