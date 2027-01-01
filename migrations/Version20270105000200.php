<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270105000200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 4B: Create history_access_tokens table for self-service magic-link access (MariaDB + SQLite)';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        $isMySql = $this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform;

        if (!$schemaManager->tablesExist(['history_access_tokens'])) {
            if ($isMySql) {
                $this->addSql(
                    'CREATE TABLE history_access_tokens ('
                    .'id VARCHAR(36) NOT NULL, '
                    .'token_hash VARCHAR(64) NOT NULL, '
                    .'email_blind_index VARCHAR(64) NOT NULL, '
                    .'expires_at DATETIME NOT NULL, '
                    .'consumed_at DATETIME DEFAULT NULL, '
                    .'created_at DATETIME NOT NULL, '
                    .'UNIQUE INDEX uniq_hat_token_hash (token_hash), '
                    .'INDEX idx_hat_email_bi (email_blind_index), '
                    .'INDEX idx_hat_expires_at (expires_at), '
                    .'PRIMARY KEY (id)'
                    .') DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB',
                );
            } else {
                $this->addSql(
                    'CREATE TABLE history_access_tokens ('
                    .'id VARCHAR(36) NOT NULL, '
                    .'token_hash VARCHAR(64) NOT NULL, '
                    .'email_blind_index VARCHAR(64) NOT NULL, '
                    .'expires_at DATETIME NOT NULL, '
                    .'consumed_at DATETIME DEFAULT NULL, '
                    .'created_at DATETIME NOT NULL, '
                    .'PRIMARY KEY (id)'
                    .')',
                );
                $this->addSql('CREATE UNIQUE INDEX uniq_hat_token_hash ON history_access_tokens (token_hash)');
                $this->addSql('CREATE INDEX idx_hat_email_bi ON history_access_tokens (email_blind_index)');
                $this->addSql('CREATE INDEX idx_hat_expires_at ON history_access_tokens (expires_at)');
            }
        }
    }

    public function down(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        if ($schemaManager->tablesExist(['history_access_tokens'])) {
            $this->addSql('DROP TABLE history_access_tokens');
        }
    }
}
