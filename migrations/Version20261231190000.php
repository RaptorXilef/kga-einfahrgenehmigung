<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261231190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 1A: Create roles and users tables for Identity Core and RBAC (MariaDB + SQLite)';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        $isMySql = $this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform;

        if (!$schemaManager->tablesExist(['roles'])) {
            if ($isMySql) {
                $this->addSql(
                    'CREATE TABLE roles ('
                    .'id VARCHAR(64) NOT NULL, '
                    .'name VARCHAR(100) NOT NULL, '
                    .'description VARCHAR(255) DEFAULT NULL, '
                    .'permissions JSON NOT NULL, '
                    .'avatar_path VARCHAR(255) DEFAULT NULL, '
                    .'is_system TINYINT(1) NOT NULL, '
                    .'created_at DATETIME NOT NULL, '
                    .'updated_at DATETIME NOT NULL, '
                    .'UNIQUE INDEX uniq_roles_name (name), '
                    .'PRIMARY KEY (id)'
                    .') DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB',
                );
            } else {
                $this->addSql(
                    'CREATE TABLE roles ('
                    .'id VARCHAR(64) NOT NULL, '
                    .'name VARCHAR(100) NOT NULL, '
                    .'description VARCHAR(255) DEFAULT NULL, '
                    .'permissions CLOB NOT NULL, '
                    .'avatar_path VARCHAR(255) DEFAULT NULL, '
                    .'is_system BOOLEAN NOT NULL, '
                    .'created_at DATETIME NOT NULL, '
                    .'updated_at DATETIME NOT NULL, '
                    .'PRIMARY KEY (id)'
                    .')',
                );
                $this->addSql('CREATE UNIQUE INDEX uniq_roles_name ON roles (name)');
            }
        }

        if (!$schemaManager->tablesExist(['users'])) {
            if ($isMySql) {
                $this->addSql(
                    'CREATE TABLE users ('
                    .'id VARCHAR(36) NOT NULL, '
                    .'username VARCHAR(80) NOT NULL, '
                    .'username_normalized VARCHAR(80) NOT NULL, '
                    .'email VARCHAR(180) DEFAULT NULL, '
                    .'password_hash VARCHAR(255) NOT NULL, '
                    .'direct_permissions JSON NOT NULL, '
                    .'is_superadmin TINYINT(1) NOT NULL, '
                    .'is_active TINYINT(1) NOT NULL, '
                    .'must_change_password TINYINT(1) NOT NULL, '
                    .'avatar_path VARCHAR(255) DEFAULT NULL, '
                    .'last_seen_changelog VARCHAR(32) DEFAULT NULL, '
                    .'created_at DATETIME NOT NULL, '
                    .'updated_at DATETIME NOT NULL, '
                    .'role_id VARCHAR(64) NOT NULL, '
                    .'INDEX idx_users_role_id (role_id), '
                    .'INDEX idx_users_active_superadmin (is_active, is_superadmin), '
                    .'UNIQUE INDEX uniq_users_username_normalized (username_normalized), '
                    .'UNIQUE INDEX uniq_users_email (email), '
                    .'PRIMARY KEY (id), '
                    .'CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE RESTRICT'
                    .') DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB',
                );
            } else {
                $this->addSql(
                    'CREATE TABLE users ('
                    .'id VARCHAR(36) NOT NULL, '
                    .'username VARCHAR(80) NOT NULL, '
                    .'username_normalized VARCHAR(80) NOT NULL, '
                    .'email VARCHAR(180) DEFAULT NULL, '
                    .'password_hash VARCHAR(255) NOT NULL, '
                    .'direct_permissions CLOB NOT NULL, '
                    .'is_superadmin BOOLEAN NOT NULL, '
                    .'is_active BOOLEAN NOT NULL, '
                    .'must_change_password BOOLEAN NOT NULL, '
                    .'avatar_path VARCHAR(255) DEFAULT NULL, '
                    .'last_seen_changelog VARCHAR(32) DEFAULT NULL, '
                    .'created_at DATETIME NOT NULL, '
                    .'updated_at DATETIME NOT NULL, '
                    .'role_id VARCHAR(64) NOT NULL, '
                    .'PRIMARY KEY (id), '
                    .'CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE'
                    .')',
                );
                $this->addSql('CREATE INDEX idx_users_role_id ON users (role_id)');
                $this->addSql('CREATE INDEX idx_users_active_superadmin ON users (is_active, is_superadmin)');
                $this->addSql('CREATE UNIQUE INDEX uniq_users_username_normalized ON users (username_normalized)');
                $this->addSql('CREATE UNIQUE INDEX uniq_users_email ON users (email)');
            }
        }
    }

    public function down(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();

        if ($schemaManager->tablesExist(['users'])) {
            $this->addSql('DROP TABLE users');
        }

        if ($schemaManager->tablesExist(['roles'])) {
            $this->addSql('DROP TABLE roles');
        }
    }
}
