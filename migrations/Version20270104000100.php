<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270104000100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 3B: Create disposable_email_domains table with builtin seed entries (MariaDB + SQLite)';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        $isMySql = $this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform;

        if (!$schemaManager->tablesExist(['disposable_email_domains'])) {
            if ($isMySql) {
                $this->addSql(
                    'CREATE TABLE disposable_email_domains ('
                    .'id VARCHAR(36) NOT NULL, '
                    .'domain VARCHAR(191) NOT NULL, '
                    .'list_type VARCHAR(16) NOT NULL, '
                    .'source VARCHAR(24) NOT NULL, '
                    .'updated_at DATETIME NOT NULL, '
                    .'UNIQUE INDEX uniq_ded_domain (domain), '
                    .'INDEX idx_ded_list_type (list_type), '
                    .'INDEX idx_ded_source (source), '
                    .'PRIMARY KEY (id)'
                    .') DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB',
                );
            } else {
                $this->addSql(
                    'CREATE TABLE disposable_email_domains ('
                    .'id VARCHAR(36) NOT NULL, '
                    .'domain VARCHAR(191) NOT NULL, '
                    .'list_type VARCHAR(16) NOT NULL, '
                    .'source VARCHAR(24) NOT NULL, '
                    .'updated_at DATETIME NOT NULL, '
                    .'PRIMARY KEY (id)'
                    .')',
                );
                $this->addSql('CREATE UNIQUE INDEX uniq_ded_domain ON disposable_email_domains (domain)');
                $this->addSql('CREATE INDEX idx_ded_list_type ON disposable_email_domains (list_type)');
                $this->addSql('CREATE INDEX idx_ded_source ON disposable_email_domains (source)');
            }
        }

        $seedDomains = [
            '00000000-0000-4000-8000-000000000101' => 'mailinator.com',
            '00000000-0000-4000-8000-000000000102' => '10minutemail.com',
            '00000000-0000-4000-8000-000000000103' => 'tempmail.com',
            '00000000-0000-4000-8000-000000000104' => 'trashmail.com',
            '00000000-0000-4000-8000-000000000105' => 'yopmail.com',
            '00000000-0000-4000-8000-000000000106' => 'guerrillamail.com',
            '00000000-0000-4000-8000-000000000107' => 'sharklasers.com',
            '00000000-0000-4000-8000-000000000108' => 'throwawaymail.com',
        ];

        $insertPrefix = $isMySql
            ? 'INSERT IGNORE INTO disposable_email_domains'
            : 'INSERT OR IGNORE INTO disposable_email_domains';

        foreach ($seedDomains as $id => $domain) {
            $this->addSql(
                $insertPrefix." (id, domain, list_type, source, updated_at) VALUES (:id, :domain, 'block', 'builtin', '2027-01-01 00:00:00')",
                ['id' => $id, 'domain' => $domain],
            );
        }
    }

    public function down(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        if ($schemaManager->tablesExist(['disposable_email_domains'])) {
            $this->addSql('DROP TABLE disposable_email_domains');
        }
    }
}
