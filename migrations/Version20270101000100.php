<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270101000100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 1B-1: Add MFA TOTP and recovery code columns to users table (MariaDB + SQLite)';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        if (!$schemaManager->tablesExist(['users'])) {
            return;
        }

        $existingColumns = [];
        foreach ($schemaManager->listTableColumns('users') as $column) {
            $existingColumns[strtolower($column->getName())] = true;
        }

        $isMySql = $this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform;

        if (!isset($existingColumns['totp_secret_encrypted'])) {
            $this->addSql($isMySql
                ? 'ALTER TABLE users ADD totp_secret_encrypted LONGTEXT DEFAULT NULL'
                : 'ALTER TABLE users ADD COLUMN totp_secret_encrypted CLOB DEFAULT NULL');
        }

        if (!isset($existingColumns['totp_enabled_at'])) {
            $this->addSql($isMySql
                ? 'ALTER TABLE users ADD totp_enabled_at DATETIME DEFAULT NULL'
                : 'ALTER TABLE users ADD COLUMN totp_enabled_at DATETIME DEFAULT NULL');
        }

        if (!isset($existingColumns['totp_last_used_slice'])) {
            $this->addSql($isMySql
                ? 'ALTER TABLE users ADD totp_last_used_slice INT DEFAULT NULL'
                : 'ALTER TABLE users ADD COLUMN totp_last_used_slice INTEGER DEFAULT NULL');
        }

        if (!isset($existingColumns['recovery_codes_json'])) {
            $this->addSql($isMySql
                ? 'ALTER TABLE users ADD recovery_codes_json JSON DEFAULT NULL'
                : 'ALTER TABLE users ADD COLUMN recovery_codes_json CLOB DEFAULT NULL');
        }
    }

    public function down(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        if (!$schemaManager->tablesExist(['users'])) {
            return;
        }

        $existingColumns = [];
        foreach ($schemaManager->listTableColumns('users') as $column) {
            $existingColumns[strtolower($column->getName())] = true;
        }

        foreach (['recovery_codes_json', 'totp_last_used_slice', 'totp_enabled_at', 'totp_secret_encrypted'] as $columnName) {
            if (isset($existingColumns[$columnName])) {
                $this->addSql(sprintf('ALTER TABLE users DROP COLUMN %s', $columnName));
            }
        }
    }
}
