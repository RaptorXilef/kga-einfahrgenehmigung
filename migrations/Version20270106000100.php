<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270106000100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 5A: Add composite index idx_permits_payment_paid_at on permits (payment_status, paid_at) (MariaDB + SQLite)';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        if (!$schemaManager->tablesExist(['permits'])) {
            return;
        }

        $table = $schemaManager->introspectTable('permits');
        if (!$table->hasIndex('idx_permits_payment_paid_at')) {
            $this->addSql('CREATE INDEX idx_permits_payment_paid_at ON permits (payment_status, paid_at)');
        }
    }

    public function down(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        if (!$schemaManager->tablesExist(['permits'])) {
            return;
        }

        $table = $schemaManager->introspectTable('permits');
        if (!$table->hasIndex('idx_permits_payment_paid_at')) {
            return;
        }

        if ($this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform) {
            $this->addSql('DROP INDEX idx_permits_payment_paid_at ON permits');
        } else {
            $this->addSql('DROP INDEX idx_permits_payment_paid_at');
        }
    }
}
