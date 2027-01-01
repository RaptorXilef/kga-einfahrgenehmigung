<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270101000200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 1B-2: Create user_passkeys table for WebAuthn Passkeys (MariaDB + SQLite)';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        if ($schemaManager->tablesExist(['user_passkeys'])) {
            return;
        }

        $isMySql = $this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform;

        if ($isMySql) {
            $this->addSql(
                'CREATE TABLE user_passkeys ('
                .'id VARCHAR(36) NOT NULL, '
                .'credential_id_hash VARCHAR(64) NOT NULL, '
                .'credential_id_b64 LONGTEXT NOT NULL, '
                .'credential_record_json LONGTEXT NOT NULL, '
                .'label VARCHAR(100) NOT NULL, '
                .'sign_count INT DEFAULT 0 NOT NULL, '
                .'created_at DATETIME NOT NULL, '
                .'last_used_at DATETIME DEFAULT NULL, '
                .'user_id VARCHAR(36) NOT NULL, '
                .'INDEX idx_user_passkeys_user_id (user_id), '
                .'UNIQUE INDEX uniq_user_passkeys_credential_id_hash (credential_id_hash), '
                .'PRIMARY KEY (id), '
                .'CONSTRAINT fk_user_passkeys_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE'
                .') DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB',
            );
        } else {
            $this->addSql(
                'CREATE TABLE user_passkeys ('
                .'id VARCHAR(36) NOT NULL, '
                .'credential_id_hash VARCHAR(64) NOT NULL, '
                .'credential_id_b64 CLOB NOT NULL, '
                .'credential_record_json CLOB NOT NULL, '
                .'label VARCHAR(100) NOT NULL, '
                .'sign_count INTEGER DEFAULT 0 NOT NULL, '
                .'created_at DATETIME NOT NULL, '
                .'last_used_at DATETIME DEFAULT NULL, '
                .'user_id VARCHAR(36) NOT NULL, '
                .'PRIMARY KEY (id), '
                .'CONSTRAINT fk_user_passkeys_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE'
                .')',
            );
            $this->addSql('CREATE INDEX idx_user_passkeys_user_id ON user_passkeys (user_id)');
            $this->addSql('CREATE UNIQUE INDEX uniq_user_passkeys_credential_id_hash ON user_passkeys (credential_id_hash)');
        }
    }

    public function down(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        if ($schemaManager->tablesExist(['user_passkeys'])) {
            $this->addSql('DROP TABLE user_passkeys');
        }
    }
}
