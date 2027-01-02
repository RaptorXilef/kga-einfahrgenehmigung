<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270106000200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 5B: Create email_templates table for DB-backed transactional email overrides (MariaDB + SQLite)';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        $isMySql = $this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform;

        if (!$schemaManager->tablesExist(['email_templates'])) {
            if ($isMySql) {
                $this->addSql(
                    'CREATE TABLE email_templates ('
                    .'template_key VARCHAR(64) NOT NULL, '
                    .'subject_template VARCHAR(255) NOT NULL, '
                    .'body_template LONGTEXT NOT NULL, '
                    .'updated_by_user_id VARCHAR(36) DEFAULT NULL, '
                    .'updated_at DATETIME NOT NULL, '
                    .'PRIMARY KEY (template_key)'
                    .') DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB',
                );
            } else {
                $this->addSql(
                    'CREATE TABLE email_templates ('
                    .'template_key VARCHAR(64) NOT NULL, '
                    .'subject_template VARCHAR(255) NOT NULL, '
                    .'body_template CLOB NOT NULL, '
                    .'updated_by_user_id VARCHAR(36) DEFAULT NULL, '
                    .'updated_at DATETIME NOT NULL, '
                    .'PRIMARY KEY (template_key)'
                    .')',
                );
            }
        }
    }

    public function down(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        if ($schemaManager->tablesExist(['email_templates'])) {
            $this->addSql('DROP TABLE email_templates');
        }
    }
}
