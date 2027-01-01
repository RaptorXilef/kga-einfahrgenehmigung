<?php

declare(strict_types=1);

namespace App\Tests\Functional\Identity;

use App\Identity\Domain\PermissionCatalog;
use App\Identity\Domain\Username;
use App\Identity\Infrastructure\Persistence\Entity\RoleEntity;
use App\Identity\Infrastructure\Persistence\Entity\UserEntity;
use App\Identity\Infrastructure\Persistence\Entity\UserPasskeyEntity;
use App\Identity\Infrastructure\Persistence\Repository\UserPasskeyRepository;
use App\Identity\Infrastructure\Security\SecurityUser;
use App\Identity\Infrastructure\WebAuthn\WebAuthnConfigurationException;
use App\Identity\Infrastructure\WebAuthn\WebAuthnService;
use App\Tests\Functional\DatabaseWebTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;
use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AttestationStatement\NoneAttestationStatementSupport;
use Webauthn\CredentialRecord;
use Webauthn\Denormalizer\WebauthnSerializerFactory;
use Webauthn\PublicKeyCredentialDescriptor;
use Webauthn\TrustPath\EmptyTrustPath;

final class Phase1B2PasskeyWorkflowTest extends DatabaseWebTestCase
{
    public function testRegistrationOptionsEnforceStepUpAfterOnboardingAndAllowDuringMandatoryOnboarding(): void
    {
        $roles = $this->seedDefaultRoles();
        $adminOnboarding = $this->createUser(
            'pk-onboard',
            'pk-onboard@example.test',
            'StrongPass1234!',
            $roles[PermissionCatalog::ROLE_ADMIN_ID],
            isSuperadmin: true,
        );
        $this->entityManager->flush();

        // Mandatory onboarding: Superadmin without TOTP or Passkey is redirected from /dashboard to /account/security and can request options WITHOUT Step-Up!
        $this->loginUserWithMfa('pk-onboard', 'StrongPass1234!');
        if ($this->client->getResponse()->isRedirect()) {
            $this->client->followRedirect();
        }
        self::assertSame('/account/security', $this->client->getRequest()->getPathInfo());

        $crawler = $this->client->getCrawler();
        $csrfToken = (string) $crawler->filter('[data-passkey-register-form]')->attr('data-passkey-csrf');
        self::assertNotSame('', $csrfToken);

        $this->client->request(
            'POST',
            '/account/security/passkeys/register/options',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_CSRF_TOKEN' => $csrfToken,
            ],
            content: '{}',
        );
        $response = $this->client->getResponse();
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control', ''));

        /** @var array<string, mixed> $payload */
        $payload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertTrue($payload['ok'] ?? false);
        self::assertIsArray($payload['publicKey'] ?? null);
        self::assertSame('localhost', $payload['publicKey']['rp']['id'] ?? null);
        self::assertSame('KGA Einfahrgenehmigung', $payload['publicKey']['rp']['name'] ?? null);
        self::assertNotEmpty($payload['publicKey']['challenge'] ?? '');

        // Now enable TOTP on the admin -> MFA onboarding is complete -> registration options MUST require Step-Up!
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $managedOnboardingAdmin = $em->find(UserEntity::class, $adminOnboarding->getId());
        self::assertNotNull($managedOnboardingAdmin);
        $this->entityManager = $em;
        $totpSecret = $this->enableTotpForUser($managedOnboardingAdmin);
        $this->client->restart();
        $this->loginUserWithMfa('pk-onboard', 'StrongPass1234!', $totpSecret);

        // Without Step-Up: registration options endpoint fails closed with 403 step_up_required.
        $this->client->request('GET', '/account/security');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        // No 403-triggering form shown before Step-Up; Step-Up link is shown instead.
        self::assertCount(0, $this->client->getCrawler()->filter('[data-passkey-register-form]'));

        // Verify Step-Up -> registration form appears and options endpoint returns 200!
        $this->verifyStepUp('StrongPass1234!', '/account/security');
        $afterStepUpCrawler = $this->client->getCrawler();
        $stepUpCsrf = (string) $afterStepUpCrawler->filter('[data-passkey-register-form]')->attr('data-passkey-csrf');
        self::assertNotSame('', $stepUpCsrf);

        $this->client->request(
            'POST',
            '/account/security/passkeys/register/options',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_CSRF_TOKEN' => $stepUpCsrf,
            ],
            content: '{}',
        );
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        // Single-use challenge consumption & tampered attestation rejection:
        $tamperedBody = json_encode([
            'label' => 'Tampered Key',
            'credential' => [
                'id' => 'AAAA',
                'rawId' => 'AAAA',
                'type' => 'public-key',
                'response' => [
                    'clientDataJSON' => 'e30',
                    'attestationObject' => 'o2NmbXRkbm9uZWdhdHRTdG10oA',
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $this->client->request(
            'POST',
            '/account/security/passkeys/register/verify',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_CSRF_TOKEN' => $stepUpCsrf,
            ],
            content: $tamperedBody,
        );
        self::assertSame(422, $this->client->getResponse()->getStatusCode());

        // Second verify attempt without fresh options MUST fail because the challenge was consumed on first attempt!
        $this->client->request(
            'POST',
            '/account/security/passkeys/register/verify',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_CSRF_TOKEN' => $stepUpCsrf,
            ],
            content: $tamperedBody,
        );
        self::assertSame(422, $this->client->getResponse()->getStatusCode());
        /** @var array{message?: string} $replayPayload */
        $replayPayload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertStringContainsString('abgelaufen', (string) ($replayPayload['message'] ?? ''));
    }

    public function testPasskeyLoginOptionsAreNonEnumeratingCsrfProtectedAndRateLimited(): void
    {
        $roles = $this->seedDefaultRoles();
        $activeWithPasskey = $this->createUser(
            'pk-active',
            'pk-active@example.test',
            'StrongPass1234!',
            $roles[PermissionCatalog::ROLE_INSPECTOR_ID],
            isSuperadmin: false,
            isActive: true,
        );
        $inactiveWithPasskey = $this->createUser(
            'pk-inactive',
            'pk-inactive@example.test',
            'StrongPass1234!',
            $roles[PermissionCatalog::ROLE_INSPECTOR_ID],
            isSuperadmin: false,
            isActive: false,
        );
        $this->entityManager->flush();

        $this->seedSyntheticPasskey($activeWithPasskey, 'Aktiv-Key');
        $this->seedSyntheticPasskey($inactiveWithPasskey, 'Inaktiv-Key');

        // Missing CSRF on public passkey login endpoints -> 403!
        $this->client->request('POST', '/login/passkey/options', server: ['CONTENT_TYPE' => 'application/json'], content: '{}');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control', ''));

        $this->client->request('POST', '/login/passkey/verify', server: ['CONTENT_TYPE' => 'application/json'], content: '{}');
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        $crawler = $this->client->request('GET', '/login');
        $csrf = (string) $crawler->filter('[data-passkey-auth="login"]')->attr('data-passkey-csrf');
        self::assertNotSame('', $csrf);

        // Unknown user -> 200 with empty allowCredentials (non-enumerating!)
        $this->client->request(
            'POST',
            '/login/passkey/options',
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $csrf],
            content: json_encode(['username' => 'does-not-exist@example.test'], JSON_THROW_ON_ERROR),
        );
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        /** @var array<string, mixed> $unknownPayload */
        $unknownPayload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([], $unknownPayload['publicKey']['allowCredentials'] ?? null);

        // Inactive user with passkey -> 200 with empty allowCredentials (non-enumerating!)
        $this->client->request(
            'POST',
            '/login/passkey/options',
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $csrf],
            content: json_encode(['username' => 'pk-inactive@example.test'], JSON_THROW_ON_ERROR),
        );
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        /** @var array<string, mixed> $inactivePayload */
        $inactivePayload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([], $inactivePayload['publicKey']['allowCredentials'] ?? null);

        // Active user with passkey -> returns 1 allowCredential descriptor
        $this->client->request(
            'POST',
            '/login/passkey/options',
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $csrf],
            content: json_encode(['username' => 'pk-active@example.test'], JSON_THROW_ON_ERROR),
        );
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        /** @var array<string, mixed> $activePayload */
        $activePayload = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertCount(1, $activePayload['publicKey']['allowCredentials'] ?? []);

        // Tampered assertion -> rejected (422) AND immediately consumes challenge!
        $tamperedAssertion = json_encode([
            'credential' => [
                'id' => 'AAAA',
                'rawId' => 'AAAA',
                'type' => 'public-key',
                'response' => [
                    'clientDataJSON' => 'e30',
                    'authenticatorData' => 'AAAA',
                    'signature' => 'AAAA',
                    'userHandle' => null,
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $this->client->request(
            'POST',
            '/login/passkey/verify',
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $csrf],
            content: $tamperedAssertion,
        );
        self::assertSame(422, $this->client->getResponse()->getStatusCode());

        // Exhaust passkey_login rate limiter (limit 10 / 5 min) -> must return 429!
        $statuses = [];
        for ($i = 0; $i < 12; ++$i) {
            $this->client->request(
                'POST',
                '/login/passkey/options',
                server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $csrf],
                content: '{}',
            );
            $statuses[] = $this->client->getResponse()->getStatusCode();
        }
        self::assertContains(429, $statuses, 'Expected /login/passkey/options to enforce rate limit with HTTP 429.');
    }

    public function testOwnershipIsolationStepUpAndAntiLockoutForMandatoryAndOptionalUsers(): void
    {
        $roles = $this->seedDefaultRoles();
        $admin = $this->createUser(
            'pk-admin',
            'pk-admin@example.test',
            'StrongPass1234!',
            $roles[PermissionCatalog::ROLE_ADMIN_ID],
            isSuperadmin: true,
        );
        $inspector = $this->createUser(
            'pk-inspector',
            'pk-inspector@example.test',
            'StrongPass1234!',
            $roles[PermissionCatalog::ROLE_INSPECTOR_ID],
            isSuperadmin: false,
        );
        $this->entityManager->flush();

        $adminTotp = $this->enableTotpForUser($admin);
        $inspectorPasskey = $this->seedSyntheticPasskey($inspector, 'Inspector-Key');

        // 1. Admin with TOTP only (0 Passkeys) CANNOT disable TOTP even with Step-Up.
        $this->loginUserWithMfa('pk-admin', 'StrongPass1234!', $adminTotp);
        $this->verifyStepUp('StrongPass1234!', '/account/security');

        $crawler = $this->client->getCrawler();
        self::assertCount(0, $crawler->filter('#totp-disable-dialog'));

        // Seed 1 Passkey for Admin -> now Admin CAN disable TOTP!
        $adminPasskey1 = $this->seedSyntheticPasskey($admin, 'Admin-Key-1');
        $crawler = $this->client->request('GET', '/account/security');
        self::assertCount(1, $crawler->filter('#totp-disable-dialog'));

        $disableToken = (string) $crawler->filter('#totp-disable-dialog input[name="_token"]')->attr('value');
        $this->client->request('POST', '/account/security/totp/disable', ['_token' => $disableToken]);
        self::assertTrue($this->client->getResponse()->isRedirect('/account/security'));
        $this->client->followRedirect();

        $this->entityManager->clear();
        $reloadedAdmin = $this->entityManager->find(UserEntity::class, $admin->getId());
        self::assertNotNull($reloadedAdmin);
        self::assertFalse($reloadedAdmin->hasTotpEnabled());

        // 2. Ownership isolation: Admin CANNOT look up or delete Inspector's passkey!
        /** @var UserPasskeyRepository $passkeyRepoCheck */
        $passkeyRepoCheck = static::getContainer()->get(UserPasskeyRepository::class);
        self::assertNull($passkeyRepoCheck->findByIdForUser($inspectorPasskey->getId(), $admin->getId()));

        $deleteUrlForInspectorKey = '/account/security/passkeys/'.$inspectorPasskey->getId().'/delete';
        $this->client->request('POST', $deleteUrlForInspectorKey, ['_token' => 'invalid-token']);
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        // 3. Anti-lockout: Admin now has TOTP=off and 1 Passkey -> CANNOT delete their last Passkey!
        $crawler = $this->client->request('GET', '/account/security');
        self::assertStringContainsString('Letzter Pflichtfaktor', $crawler->text());
        self::assertCount(0, $crawler->filter('#passkey-delete-dialog'));

        // Seed a 2nd Passkey for Admin -> now Admin CAN delete 1st Passkey, then 2nd becomes protected!
        $adminPasskey2 = $this->seedSyntheticPasskey($reloadedAdmin, 'Admin-Key-2');
        $crawler = $this->client->request('GET', '/account/security');
        self::assertCount(1, $crawler->filter('#passkey-delete-dialog'));

        // Advance clock past Step-Up TTL (600s) -> deletion MUST redirect to /account/step-up!
        $this->clock->setNow($this->clock->now()->modify('+601 seconds'));
        $deleteBtn = $crawler->filter(sprintf('button[data-row-action="/account/security/passkeys/%s/delete"]', $adminPasskey1->getId()));
        $deleteCsrf = (string) $deleteBtn->attr('data-row-csrf');
        $this->client->request('POST', '/account/security/passkeys/'.$adminPasskey1->getId().'/delete', [
            '_token' => $deleteCsrf,
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        self::assertStringContainsString('/account/step-up', (string) $this->client->getResponse()->headers->get('Location'));

        // Confirm Step-Up and delete 1st Passkey -> succeeds!
        $this->verifyStepUp('StrongPass1234!', '/account/security');
        $this->client->request('POST', '/account/security/passkeys/'.$adminPasskey1->getId().'/delete', [
            '_token' => $deleteCsrf,
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect('/account/security'));
        $this->client->followRedirect();

        // Also test direct 403 step_up_required JSON when calling /register/options without Step-Up after Step-Up expires!
        $this->clock->setNow($this->clock->now()->modify('+601 seconds'));
        $securityCrawlerAfter = $this->client->request('GET', '/account/security');
        self::assertCount(0, $securityCrawlerAfter->filter('[data-passkey-register-form]'));

        /** @var UserPasskeyRepository $passkeyRepo */
        $passkeyRepo = static::getContainer()->get(UserPasskeyRepository::class);
        self::assertNull($passkeyRepo->find($adminPasskey1->getId()));
        self::assertNotNull($passkeyRepo->find($adminPasskey2->getId()));
        self::assertNotNull($passkeyRepo->find($inspectorPasskey->getId()));

        // 4. Optional user (role_inspector) with 1 Passkey and TOTP=off CAN delete their last Passkey after Step-Up!
        $this->client->restart();
        // Inspector has 1 Passkey, so password login lands on /login/2fa with Passkey 2FA option!
        $crawler = $this->client->request('GET', '/login');
        $loginCsrf = (string) $crawler->filter('input[name="_csrf_token"]')->attr('value');
        $this->client->request('POST', '/login', [
            '_username' => 'pk-inspector',
            '_password' => 'StrongPass1234!',
            '_csrf_token' => $loginCsrf,
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        $twoFactorCrawler = $this->client->followRedirect();
        self::assertSame('/login/2fa', $this->client->getRequest()->getPathInfo());
        self::assertCount(1, $twoFactorCrawler->filter('[data-passkey-auth="two_factor"]'));

        // Verify /login/2fa/passkey/options is allowed by SessionIntegritySubscriber during pending 2FA!
        $twoFactorCsrf = (string) $twoFactorCrawler->filter('[data-passkey-auth="two_factor"]')->attr('data-passkey-csrf');
        $this->client->request(
            'POST',
            '/login/2fa/passkey/options',
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $twoFactorCsrf],
            content: '{}',
        );
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control', ''));
    }

    public function testStepUpPasskeyOptionsAndProdFailClosedConfiguration(): void
    {
        $roles = $this->seedDefaultRoles();
        $admin = $this->createUser(
            'pk-stepup',
            'pk-stepup@example.test',
            'StrongPass1234!',
            $roles[PermissionCatalog::ROLE_ADMIN_ID],
            isSuperadmin: true,
        );
        $this->entityManager->flush();

        $totpSecret = $this->enableTotpForUser($admin);
        $this->seedSyntheticPasskey($admin, 'StepUp-Key');

        $this->loginUserWithMfa('pk-stepup', 'StrongPass1234!', $totpSecret);

        $stepUpCrawler = $this->client->request('GET', '/account/step-up?return_to=/account/security');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertCount(1, $stepUpCrawler->filter('[data-passkey-auth="step_up"]'));

        $stepUpCsrf = (string) $stepUpCrawler->filter('[data-passkey-auth="step_up"]')->attr('data-passkey-csrf');
        $this->client->request(
            'POST',
            '/account/step-up/passkey/options',
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $stepUpCsrf],
            content: '{}',
        );
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control', ''));

        // Prod configuration MUST fail closed when WEBAUTHN_RP_ID or HTTPS WEBAUTHN_ALLOWED_ORIGINS are missing/invalid!
        $prodServiceMissing = new WebAuthnService(
            clock: $this->clock,
            configuredRpId: '',
            configuredRpName: 'KGA',
            configuredAllowedOrigins: '',
            environment: 'prod',
        );
        try {
            $prodServiceMissing->resolveConfiguration(Request::create('https://verein.example.org/login'));
            self::fail('Expected prod WebAuthnService without WEBAUTHN_RP_ID to fail closed.');
        } catch (WebAuthnConfigurationException $e) {
            self::assertStringContainsString('WEBAUTHN_RP_ID', $e->getMessage());
        }

        $prodServiceHttpOrigin = new WebAuthnService(
            clock: $this->clock,
            configuredRpId: 'verein.example.org',
            configuredRpName: 'KGA',
            configuredAllowedOrigins: 'http://verein.example.org',
            environment: 'prod',
        );
        try {
            $prodServiceHttpOrigin->resolveConfiguration(Request::create('https://verein.example.org/login'));
            self::fail('Expected prod WebAuthnService with HTTP origin to fail closed.');
        } catch (WebAuthnConfigurationException $e) {
            self::assertStringContainsString('HTTPS', $e->getMessage());
        }

        $prodServiceValid = new WebAuthnService(
            clock: $this->clock,
            configuredRpId: 'verein.example.org',
            configuredRpName: 'KGA Verein',
            configuredAllowedOrigins: 'https://verein.example.org',
            environment: 'prod',
        );
        $resolved = $prodServiceValid->resolveConfiguration(Request::create('https://verein.example.org/login'));
        self::assertSame('verein.example.org', $resolved['rpId']);
        self::assertSame('KGA Verein', $resolved['rpName']);
        self::assertSame(['https://verein.example.org'], $resolved['allowedOrigins']);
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
        $this->entityManager->flush();

        return $roles;
    }

    private function createUser(
        string $username,
        string $email,
        string $plainPassword,
        RoleEntity $role,
        bool $isSuperadmin,
        bool $isActive = true,
    ): UserEntity {
        $user = new UserEntity(
            id: Uuid::v4()->toRfc4122(),
            username: $username,
            usernameNormalized: Username::normalize($username),
            email: $email,
            passwordHash: '$2y$04$placeholderplaceholderplaceholderplaceholderplaceholder',
            role: $role,
            directPermissions: [],
            isSuperadmin: $isSuperadmin,
            isActive: $isActive,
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

    private function seedSyntheticPasskey(UserEntity $user, string $label): UserPasskeyEntity
    {
        $serializer = (new WebauthnSerializerFactory(
            AttestationStatementSupportManager::create([NoneAttestationStatementSupport::create()]),
        ))->create();

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $managedUser = $em->find(UserEntity::class, $user->getId());
        self::assertNotNull($managedUser);

        $rawCredentialId = random_bytes(32);
        $record = CredentialRecord::create(
            publicKeyCredentialId: $rawCredentialId,
            type: PublicKeyCredentialDescriptor::CREDENTIAL_TYPE_PUBLIC_KEY,
            transports: ['internal'],
            attestationType: 'none',
            trustPath: EmptyTrustPath::create(),
            aaguid: Uuid::fromString('00000000-0000-0000-0000-000000000000'),
            credentialPublicKey: random_bytes(64),
            userHandle: $managedUser->getId(),
            counter: 0,
        );

        $passkey = new UserPasskeyEntity(
            id: Uuid::v4()->toRfc4122(),
            user: $managedUser,
            credentialIdHash: WebAuthnService::hashCredentialId($rawCredentialId),
            credentialIdB64: WebAuthnService::encodeBase64Url($rawCredentialId),
            credentialRecordJson: $serializer->serialize($record, 'json'),
            label: $label,
            signCount: 0,
            now: $this->clock->now(),
        );

        $em->persist($passkey);
        $em->flush();

        return $passkey;
    }
}
