<?php

declare(strict_types=1);

namespace App\Tests\Functional;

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
}
