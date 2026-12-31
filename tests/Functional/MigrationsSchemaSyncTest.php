<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\TestDatabaseCleaner;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\ORM\Tools\SchemaValidator;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

final class MigrationsSchemaSyncTest extends KernelTestCase
{
    public function testMigrationsExecuteFromEmptyDatabaseAndMatchDoctrineSchema(): void
    {
        $kernel = self::bootKernel();

        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $connection = $entityManager->getConnection();

        TestDatabaseCleaner::dropAllTables($connection);

        $application = new Application($kernel);
        $application->setAutoExit(false);

        $output = new BufferedOutput();
        $exitCode = $application->run(new ArrayInput([
            'command' => 'doctrine:migrations:migrate',
            '--no-interaction' => true,
            '--allow-no-migration' => true,
            '--no-ansi' => true,
        ]), $output);

        // MariaDB implicit DDL commit safeguard: reset stale DBAL transaction nesting level.
        if ($connection->getTransactionNestingLevel() > 0) {
            $connection->close();
        }

        self::assertSame(0, $exitCode, sprintf("Migrations failed:\n%s", $output->fetch()));

        $validator = new SchemaValidator($entityManager);
        $mappingErrors = $validator->validateMapping();
        self::assertSame([], $mappingErrors, 'Doctrine mapping validation reported errors.');

        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $entityManager->getConfiguration()->setUseSchemaEditorApi(true);
        $schemaTool = new SchemaTool($entityManager);
        $diffSql = array_values(array_filter(
            $schemaTool->getUpdateSchemaSql($metadata),
            static fn (string $sql): bool => !preg_match('/^\s*DROP\s+TABLE\s+[`"\[]?doctrine_migration_versions[`"\]]?\s*$/i', $sql),
        ));

        self::assertSame(
            [],
            $diffSql,
            sprintf("Schema drift detected after migrations:\n%s", implode("\n", $diffSql)),
        );
    }
}
