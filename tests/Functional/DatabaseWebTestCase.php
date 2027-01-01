<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Contracts\Crypto\SecretEncryptorInterface;
use App\Identity\Domain\RecoveryCodeService;
use App\Identity\Domain\TotpGenerator;
use App\Identity\Infrastructure\Persistence\Entity\UserEntity;
use App\Tests\Support\MutableClock;
use App\Tests\Support\TestDatabaseCleaner;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Tools\SchemaTool;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class DatabaseWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected EntityManagerInterface $entityManager;

    protected MutableClock $clock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();

        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $this->entityManager = $entityManager;

        /** @var MutableClock $clock */
        $clock = static::getContainer()->get(MutableClock::class);
        $this->clock = $clock;
        $this->clock->reset();

        $this->resetDatabase($this->entityManager);

        foreach (['cache.app', 'cache.rate_limiter'] as $cacheServiceId) {
            if (static::getContainer()->has($cacheServiceId)) {
                $cache = static::getContainer()->get($cacheServiceId);
                if ($cache instanceof CacheItemPoolInterface) {
                    $cache->clear();
                }
            }
        }
    }

    protected function tearDown(): void
    {
        $this->clock->reset();
        parent::tearDown();
    }

    private function resetDatabase(EntityManagerInterface $entityManager): void
    {
        $connection = $entityManager->getConnection();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $entityManager->getConfiguration()->setUseSchemaEditorApi(true);
        $schemaTool = new SchemaTool($entityManager);

        $sqliteFilePath = $this->resolveSqliteFilePath($connection);
        if ($sqliteFilePath !== null) {
            $this->resetSqliteFromTemplate($connection, $schemaTool, $metadata, $sqliteFilePath);

            return;
        }

        TestDatabaseCleaner::dropAllTables($connection);
        if ($metadata !== []) {
            $schemaTool->createSchema($metadata);
        }
    }

    private function resolveSqliteFilePath(Connection $connection): ?string
    {
        if (!$connection->getDatabasePlatform() instanceof SQLitePlatform) {
            return null;
        }

        $rows = $connection->fetchAllAssociative('PRAGMA database_list');
        foreach ($rows as $row) {
            if (($row['name'] ?? null) === 'main') {
                $file = $row['file'] ?? '';
                if (is_string($file) && $file !== '' && $file !== ':memory:') {
                    return $file;
                }
            }
        }

        return null;
    }

    /**
     * @param list<ClassMetadata<object>> $metadata
     */
    private function resetSqliteFromTemplate(
        Connection $connection,
        SchemaTool $schemaTool,
        array $metadata,
        string $dbPath,
    ): void {
        $createSql = $metadata !== [] ? $schemaTool->getCreateSchemaSql($metadata) : [];
        $schemaHash = substr(hash('sha256', implode(";\n", $createSql)), 0, 16);
        $templatePath = sprintf('%s.%s.template.db', $dbPath, $schemaHash);

        if (!is_file($templatePath)) {
            TestDatabaseCleaner::dropAllTables($connection);
            $connection->executeStatement('PRAGMA journal_mode = DELETE');
            if ($metadata !== []) {
                $schemaTool->createSchema($metadata);
            }
            $connection->close();

            $tmpTemplatePath = $templatePath.'.'.getmypid().'.tmp';
            if (is_file($dbPath) && @copy($dbPath, $tmpTemplatePath)) {
                if (!@rename($tmpTemplatePath, $templatePath)) {
                    @unlink($tmpTemplatePath);
                }
            }
        } else {
            $connection->close();
        }

        if (is_file($templatePath)) {
            foreach ([$dbPath.'-wal', $dbPath.'-shm', $dbPath.'-journal'] as $sidecar) {
                if (is_file($sidecar)) {
                    @unlink($sidecar);
                }
            }
            copy($templatePath, $dbPath);
        }

        $connection->executeStatement('PRAGMA synchronous = OFF');
        $connection->executeStatement('PRAGMA journal_mode = MEMORY');
        $connection->executeStatement('PRAGMA temp_store = MEMORY');
        $connection->executeStatement('PRAGMA foreign_keys = ON');
    }

    /**
     * @param list<string>|null $plainRecoveryCodes
     */
    protected function enableTotpForUser(
        UserEntity $user,
        ?string $plainSecret = null,
        ?array &$plainRecoveryCodes = null,
    ): string {
        $secret = $plainSecret ?? TotpGenerator::generateSecret();
        $codes = RecoveryCodeService::generateCodes(4);
        $plainRecoveryCodes = $codes;

        /** @var SecretEncryptorInterface $encryptor */
        $encryptor = static::getContainer()->get(SecretEncryptorInterface::class);
        $user->enableTotp(
            $encryptor->encrypt($secret),
            null,
            RecoveryCodeService::hashCodes($codes, 4),
            $this->clock->now(),
        );
        $this->entityManager->flush();

        return $secret;
    }

    protected function loginUserWithMfa(string $identifier, string $password, ?string $totpSecret = null): void
    {
        $crawler = $this->client->request('GET', '/login');
        $loginToken = (string) $crawler->filter('input[name="_csrf_token"]')->attr('value');

        $this->client->request('POST', '/login', [
            '_username' => $identifier,
            '_password' => $password,
            '_csrf_token' => $loginToken,
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect());

        $afterLogin = $this->client->followRedirect();
        if ($totpSecret === null) {
            return;
        }

        self::assertSame('/login/2fa', $this->client->getRequest()->getPathInfo());
        $twoFactorToken = (string) $afterLogin->filter('form[action="/login/2fa"] input[name="_token"]')->first()->attr('value');
        $code = TotpGenerator::codeForSlice($totpSecret, TotpGenerator::currentSlice($this->clock->now()->getTimestamp()));

        $this->client->request('POST', '/login/2fa', [
            '_token' => $twoFactorToken,
            'code' => $code,
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect());
        $this->client->followRedirect();
    }

    protected function verifyStepUp(string $password, string $returnTo = '/dashboard'): void
    {
        $crawler = $this->client->request('GET', '/account/step-up?return_to='.rawurlencode($returnTo));
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        $token = (string) $crawler->filter('form[action="/account/step-up"] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/account/step-up', [
            '_token' => $token,
            'return_to' => $returnTo,
            'password' => $password,
        ]);
        self::assertTrue($this->client->getResponse()->isRedirect($returnTo));
        $this->client->followRedirect();
    }
}
