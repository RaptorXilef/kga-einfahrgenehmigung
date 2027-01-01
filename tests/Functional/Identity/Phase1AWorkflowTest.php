<?php

declare(strict_types=1);

namespace App\Tests\Functional\Identity;

use App\Identity\Domain\PermissionCatalog;
use App\Identity\Domain\Username;
use App\Identity\Infrastructure\Avatar\AvatarStorageService;
use App\Identity\Infrastructure\Persistence\Entity\RoleEntity;
use App\Identity\Infrastructure\Persistence\Entity\UserEntity;
use App\Identity\Infrastructure\Security\SecurityUser;
use App\Tests\Functional\DatabaseWebTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

final class Phase1AWorkflowTest extends DatabaseWebTestCase
{
    public function testBootstrapCommandSeedsRolesAndSuperadminIdempotently(): void
    {
        $kernel = $this->client->getKernel();
        $application = new Application($kernel);
        $application->setAutoExit(false);

        $envName = 'APP_TEST_BOOTSTRAP_PW';
        putenv($envName.'=SuperSecretPass123!');

        try {
            $output1 = new BufferedOutput();
            $exit1 = $application->run(new ArrayInput([
                'command' => 'app:identity:bootstrap-superadmin',
                '--username' => 'Admin',
                '--email' => 'admin@example.test',
                '--password-env' => $envName,
                '--no-interaction' => true,
            ]), $output1);

            self::assertSame(0, $exit1, $output1->fetch());

            // Second run must stay idempotent without error.
            $output2 = new BufferedOutput();
            $exit2 = $application->run(new ArrayInput([
                'command' => 'app:identity:bootstrap-superadmin',
                '--username' => 'admin',
                '--email' => 'admin@example.test',
                '--no-interaction' => true,
            ]), $output2);

            self::assertSame(0, $exit2, $output2->fetch());
        } finally {
            putenv($envName);
        }

        $this->entityManager->clear();
        $roles = $this->entityManager->getRepository(RoleEntity::class)->findAll();
        self::assertCount(4, $roles);

        $admin = $this->entityManager->getRepository(UserEntity::class)->findOneBy(['usernameNormalized' => 'admin']);
        self::assertInstanceOf(UserEntity::class, $admin);
        self::assertTrue($admin->isSuperadmin());
        self::assertTrue($admin->isActive());
        self::assertSame(PermissionCatalog::ROLE_ADMIN_ID, $admin->getRole()->getId());
    }

    public function testLoginWithPlainUsernameAndLegacyBcryptHashRehashesTransparently(): void
    {
        $adminRole = $this->seedDefaultRoles()[PermissionCatalog::ROLE_ADMIN_ID];
        $legacyBcryptHash = password_hash('LegacyPass1234!', PASSWORD_BCRYPT, ['cost' => 12]);
        self::assertStringStartsWith('$2y$12$', $legacyBcryptHash);

        $user = new UserEntity(
            id: Uuid::v4()->toRfc4122(),
            username: 'Admin',
            usernameNormalized: 'admin',
            email: null,
            passwordHash: $legacyBcryptHash,
            role: $adminRole,
            directPermissions: [],
            isSuperadmin: true,
            isActive: true,
            mustChangePassword: false,
            now: $this->clock->now(),
        );
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        // Real form login with plain username (case-insensitive) and CSRF token.
        $crawler = $this->client->request('GET', '/login');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $csrfToken = (string) $crawler->filter('input[name="_csrf_token"]')->attr('value');

        $this->client->request('POST', '/login', [
            '_username' => 'admin',
            '_password' => 'LegacyPass1234!',
            '_csrf_token' => $csrfToken,
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        $this->client->followRedirect();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('Willkommen, Admin', (string) $this->client->getResponse()->getContent());

        // Subsequent request stays authenticated (proves in-memory password fingerprint synced after rehash).
        $this->client->request('GET', '/profile');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        // Password hash in DB must have been transparently upgraded from $2y$12$ to auto (argon2id/modern).
        $this->entityManager->clear();
        $reloaded = $this->entityManager->find(UserEntity::class, $user->getId());
        self::assertInstanceOf(UserEntity::class, $reloaded);
        self::assertNotSame($legacyBcryptHash, $reloaded->getPasswordHash());
        self::assertTrue(password_verify('LegacyPass1234!', $reloaded->getPasswordHash()));
    }

    public function testLoginThrottlingAndCsrfProtectionAndLogoutMethodGuard(): void
    {
        $adminRole = $this->seedDefaultRoles()[PermissionCatalog::ROLE_ADMIN_ID];
        $this->createUser('ThrottleUser', 'throttle@example.test', 'StrongPass1234!', $adminRole, false, true);

        // Invalid CSRF on login fails cleanly.
        $this->client->request('POST', '/login', [
            '_username' => 'ThrottleUser',
            '_password' => 'StrongPass1234!',
            '_csrf_token' => 'invalid-csrf-token',
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        $this->client->followRedirect();
        self::assertStringContainsString('Sicherheits-Token', (string) $this->client->getResponse()->getContent());

        // 5 failed password attempts trigger login throttling on the 6th.
        for ($attempt = 1; $attempt <= 6; ++$attempt) {
            $crawler = $this->client->request('GET', '/login');
            $token = (string) $crawler->filter('input[name="_csrf_token"]')->attr('value');

            $this->client->request('POST', '/login', [
                '_username' => 'ThrottleUser',
                '_password' => 'WrongPassword123!',
                '_csrf_token' => $token,
            ]);
            self::assertTrue($this->client->getResponse()->isRedirect());
            $this->client->followRedirect();
        }

        self::assertStringContainsString(
            'Zu viele fehlgeschlagene Anmeldeversuche',
            (string) $this->client->getResponse()->getContent(),
        );

        // GET /logout must be rejected with 405 Method Not Allowed.
        $this->client->request('GET', '/logout');
        self::assertSame(405, $this->client->getResponse()->getStatusCode());
    }

    public function testSessionInvalidatesImmediatelyOnDeactivationAndPasswordChange(): void
    {
        $roles = $this->seedDefaultRoles();
        $user = $this->createUser(
            'SessionUser',
            'session@example.test',
            'InitialPass123!',
            $roles[PermissionCatalog::ROLE_INSPECTOR_ID],
            false,
            true,
        );

        $this->loginViaForm('SessionUser', 'InitialPass123!');
        $this->client->request('GET', '/dashboard');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        // Simulate admin changing user's password in DB -> active session must invalidate immediately.
        $reloaded = $this->entityManager->find(UserEntity::class, $user->getId());
        self::assertInstanceOf(UserEntity::class, $reloaded);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $newHash = $hasher->hashPassword(SecurityUser::fromEntity($reloaded), 'ChangedPass456!');
        $reloaded->changePasswordHash($newHash, false, $this->clock->now());
        $this->entityManager->flush();

        $this->client->request('GET', '/dashboard');
        self::assertTrue($this->client->getResponse()->isRedirect());
        self::assertStringContainsString('/login', (string) $this->client->getResponse()->headers->get('Location'));

        // Log in with new password, then deactivate in DB -> active session must invalidate immediately.
        $this->loginViaForm('SessionUser', 'ChangedPass456!');
        $this->client->request('GET', '/dashboard');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        $reloadedAgain = $this->entityManager->find(UserEntity::class, $user->getId());
        self::assertInstanceOf(UserEntity::class, $reloadedAgain);
        $reloadedAgain->updateAccount(
            $reloadedAgain->getUsername(),
            Username::normalize($reloadedAgain->getUsername()),
            $reloadedAgain->getEmail(),
            $reloadedAgain->getRole(),
            [],
            false,
            false,
            false,
            $this->clock->now(),
        );
        $this->entityManager->flush();

        $this->client->request('GET', '/dashboard');
        self::assertTrue($this->client->getResponse()->isRedirect());
        self::assertStringContainsString('/login', (string) $this->client->getResponse()->headers->get('Location'));
    }

    public function testMustChangePasswordRedirectsToProfileAndSelfChangeKeepsSessionAlive(): void
    {
        $roles = $this->seedDefaultRoles();
        $user = $this->createUser(
            'RotateMe',
            'rotate@example.test',
            'TempPass12345!',
            $roles[PermissionCatalog::ROLE_INSPECTOR_ID],
            false,
            true,
            true,
        );

        $this->loginViaForm('RotateMe', 'TempPass12345!');
        $this->client->request('GET', '/dashboard');
        self::assertTrue($this->client->getResponse()->isRedirect('/profile'));

        $crawler = $this->client->followRedirect();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        $pwdToken = (string) $crawler->filter('form[action="/profile/password"] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/profile/password', [
            '_token' => $pwdToken,
            'current_password' => 'TempPass12345!',
            'new_password' => 'FreshStrongPass99!',
            'confirm_password' => 'FreshStrongPass99!',
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect('/profile'));

        // User stays logged in and can now access /dashboard.
        $this->client->request('GET', '/dashboard');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        $this->entityManager->clear();
        $reloaded = $this->entityManager->find(UserEntity::class, $user->getId());
        self::assertInstanceOf(UserEntity::class, $reloaded);
        self::assertFalse($reloaded->mustChangePassword());
    }

    public function testRoleCrudDirectPermissionsAntiLockoutAndAntiEscalation(): void
    {
        $roles = $this->seedDefaultRoles();
        $superadmin = $this->createUser(
            'RootAdmin',
            'root@example.test',
            'RootSecret1234!',
            $roles[PermissionCatalog::ROLE_ADMIN_ID],
            true,
            true,
        );

        $this->loginViaForm('RootAdmin', 'RootSecret1234!');

        // 1. Create custom role via /roles/save.
        $rolesCrawler = $this->client->request('GET', '/roles');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $roleSaveToken = (string) $rolesCrawler->filter('#role-form-dialog input[name="_token"]')->attr('value');

        $this->client->request('POST', '/roles/save', [
            '_token' => $roleSaveToken,
            'id' => '',
            'name' => 'Kassenwart Lokal',
            'description' => 'Begrenzte Benutzerverwaltung',
            'permissions' => ['admin.access', 'system.users.manage', 'permits.view'],
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect('/roles'));

        $this->entityManager->clear();
        $customRole = $this->entityManager->getRepository(RoleEntity::class)->findOneBy(['name' => 'Kassenwart Lokal']);
        self::assertInstanceOf(RoleEntity::class, $customRole);

        // 2. Create user with custom role + additive direct permission (finance.view).
        $usersCrawler = $this->client->request('GET', '/users');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $userSaveToken = (string) $usersCrawler->filter('#user-form-dialog input[name="_token"]')->attr('value');

        $this->client->request('POST', '/users/save', [
            '_token' => $userSaveToken,
            'id' => '',
            'username' => 'SubManager',
            'email' => 'sub@example.test',
            'role_id' => $customRole->getId(),
            'password' => 'SubManagerPass123!',
            'is_active' => '1',
            'direct_permissions' => ['finance.view'],
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect('/users'));

        $this->entityManager->clear();
        $subManager = $this->entityManager->getRepository(UserEntity::class)->findOneBy(['usernameNormalized' => 'submanager']);
        self::assertInstanceOf(UserEntity::class, $subManager);
        self::assertSame(['finance.view'], $subManager->getDirectPermissions());
        self::assertTrue($subManager->resolveEffectivePermissions()->allows('finance.view'));
        self::assertTrue($subManager->resolveEffectivePermissions()->allows('system.users.manage'));
        self::assertFalse($subManager->resolveEffectivePermissions()->allows('system.roles.manage'));

        // 3. Anti-lockout: Superadmin cannot delete self or demote last active Superadmin.
        $this->client->request('POST', '/users/save', [
            '_token' => $userSaveToken,
            'id' => $superadmin->getId(),
            'username' => 'RootAdmin',
            'email' => 'root@example.test',
            'role_id' => PermissionCatalog::ROLE_ADMIN_ID,
            'is_active' => '0',
            'is_superadmin' => '0',
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect('/users'));
        $this->entityManager->clear();
        $stillRoot = $this->entityManager->find(UserEntity::class, $superadmin->getId());
        self::assertInstanceOf(UserEntity::class, $stillRoot);
        self::assertTrue($stillRoot->isActive());
        self::assertTrue($stillRoot->isSuperadmin());

        // 4. Logout as Superadmin, log in as SubManager -> verify anti-escalation & zero forbidden links.
        $dashboardCrawler = $this->client->request('GET', '/dashboard');
        $logoutToken = (string) $dashboardCrawler->filter('form[action="/logout"] input[name="_csrf_token"]')->attr('value');
        $this->client->request('POST', '/logout', ['_csrf_token' => $logoutToken]);

        $this->loginViaForm('SubManager', 'SubManagerPass123!');

        // SubManager has system.users.manage, NOT system.roles.manage -> /roles returns 403 and sidebar hides /roles!
        $subDashboardHtml = $this->client->request('GET', '/dashboard')->html();
        self::assertStringContainsString('href="/users"', $subDashboardHtml);
        self::assertStringNotContainsString('href="/roles"', $subDashboardHtml);

        $this->client->request('GET', '/roles');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        // SubManager attempts to escalate by granting is_superadmin and role_admin -> must be blocked!
        $subUsersCrawler = $this->client->request('GET', '/users');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $subSaveToken = (string) $subUsersCrawler->filter('#user-form-dialog input[name="_token"]')->attr('value');

        $this->client->request('POST', '/users/save', [
            '_token' => $subSaveToken,
            'id' => '',
            'username' => 'EscalatedUser',
            'email' => 'esc@example.test',
            'role_id' => PermissionCatalog::ROLE_ADMIN_ID,
            'password' => 'EscalatePass1234!',
            'is_active' => '1',
            'is_superadmin' => '1',
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect('/users'));

        $this->entityManager->clear();
        self::assertNull(
            $this->entityManager->getRepository(UserEntity::class)->findOneBy(['usernameNormalized' => 'escalateduser']),
        );
    }

    public function testUnauthorizedInspectorGets403AndSeesZeroAdminNavLinks(): void
    {
        $roles = $this->seedDefaultRoles();
        $this->createUser(
            'InspectorOne',
            'inspector@example.test',
            'InspectorPass123!',
            $roles[PermissionCatalog::ROLE_INSPECTOR_ID],
            false,
            true,
        );

        $this->loginViaForm('InspectorOne', 'InspectorPass123!');

        $crawler = $this->client->request('GET', '/dashboard');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $html = $crawler->html();
        self::assertStringNotContainsString('href="/users"', $html);
        self::assertStringNotContainsString('href="/roles"', $html);

        $this->client->request('GET', '/users');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        $this->client->request('GET', '/roles');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    public function testSafeRasterAvatarUploadRejectsSvgAndServesReencodedImageWithNosniff(): void
    {
        $roles = $this->seedDefaultRoles();
        $user = $this->createUser(
            'AvatarUser',
            'avatar@example.test',
            'AvatarPass12345!',
            $roles[PermissionCatalog::ROLE_INSPECTOR_ID],
            false,
            true,
        );

        $this->loginViaForm('AvatarUser', 'AvatarPass12345!');
        $crawler = $this->client->request('GET', '/profile');
        $avatarToken = (string) $crawler->filter('form[action="/profile/avatar"] input[name="_token"]')->attr('value');

        // 1. SVG payload (even disguised with .png extension) must be rejected.
        $svgTmp = tempnam(sys_get_temp_dir(), 'kga_svg_');
        self::assertIsString($svgTmp);
        file_put_contents($svgTmp, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        try {
            $fakePng = new UploadedFile($svgTmp, 'malicious.png', 'image/png', null, true);
            $this->client->request('POST', '/profile/avatar', ['_token' => $avatarToken], ['avatar' => $fakePng]);
            self::assertTrue($this->client->getResponse()->isRedirect('/profile'));
            $this->entityManager->clear();
            $afterSvg = $this->entityManager->find(UserEntity::class, $user->getId());
            self::assertInstanceOf(UserEntity::class, $afterSvg);
            self::assertNull($afterSvg->getAvatarPath());
        } finally {
            @unlink($svgTmp);
        }

        // 2. Real GD PNG is accepted, re-encoded, served with nosniff + no-store, and removable.
        $pngTmp = tempnam(sys_get_temp_dir(), 'kga_png_');
        self::assertIsString($pngTmp);
        $img = imagecreatetruecolor(64, 64);
        self::assertInstanceOf(\GdImage::class, $img);
        imagepng($img, $pngTmp);
        unset($img);

        $storedRelativePath = null;
        try {
            $validPng = new UploadedFile($pngTmp, 'portrait.png', 'image/png', null, true);
            $this->client->request('POST', '/profile/avatar', ['_token' => $avatarToken], ['avatar' => $validPng]);
            self::assertTrue($this->client->getResponse()->isRedirect('/profile'));

            $this->entityManager->clear();
            $afterPng = $this->entityManager->find(UserEntity::class, $user->getId());
            self::assertInstanceOf(UserEntity::class, $afterPng);
            $storedRelativePath = $afterPng->getAvatarPath();
            self::assertNotNull($storedRelativePath);
            self::assertMatchesRegularExpression('#^user/[a-f0-9-]{36}\.(webp|png)$#', $storedRelativePath);

            // Serve via authenticated route.
            $this->client->request('GET', '/avatars/user/'.$user->getId());
            $response = $this->client->getResponse();
            self::assertSame(200, $response->getStatusCode());
            self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
            self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control', ''));
            self::assertContains($response->headers->get('Content-Type'), ['image/webp', 'image/png']);

            // Remove avatar cleans up DB and filesystem.
            $this->client->request('POST', '/profile/avatar', ['_token' => $avatarToken, 'remove' => '1']);
            self::assertTrue($this->client->getResponse()->isRedirect('/profile'));
            $this->entityManager->clear();
            $afterRemove = $this->entityManager->find(UserEntity::class, $user->getId());
            self::assertInstanceOf(UserEntity::class, $afterRemove);
            self::assertNull($afterRemove->getAvatarPath());
        } finally {
            @unlink($pngTmp);
            if ($storedRelativePath !== null) {
                /** @var AvatarStorageService $avatarStorage */
                $avatarStorage = static::getContainer()->get(AvatarStorageService::class);
                $avatarStorage->delete($storedRelativePath);
            }
        }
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

    private function loginViaForm(string $identifier, string $password): void
    {
        $crawler = $this->client->request('GET', '/login');
        $token = (string) $crawler->filter('input[name="_csrf_token"]')->attr('value');

        $this->client->request('POST', '/login', [
            '_username' => $identifier,
            '_password' => $password,
            '_csrf_token' => $token,
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        $this->client->followRedirect();
    }
}
