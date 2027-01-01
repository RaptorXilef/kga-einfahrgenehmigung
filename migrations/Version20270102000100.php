<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270102000100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 2B: Create audit_logs table for unified cross-slice audit logging (MariaDB + SQLite)';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        if ($schemaManager->tablesExist(['audit_logs'])) {
            return;
        }

        $isMySql = $this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform;

        if ($isMySql) {
            $this->addSql(
                'CREATE TABLE audit_logs ('
                .'id VARCHAR(36) NOT NULL, '
                .'occurred_at DATETIME NOT NULL, '
                .'action VARCHAR(100) NOT NULL, '
                .'actor_type VARCHAR(24) NOT NULL, '
                .'actor_user_id VARCHAR(36) DEFAULT NULL, '
                .'actor_username VARCHAR(80) DEFAULT NULL, '
                .'actor_role_id VARCHAR(64) DEFAULT NULL, '
                .'actor_role_name VARCHAR(100) DEFAULT NULL, '
                .'is_superadmin_event TINYINT(1) DEFAULT 0 NOT NULL, '
                .'target_type VARCHAR(64) DEFAULT NULL, '
                .'target_id VARCHAR(80) DEFAULT NULL, '
                .'ip_address VARCHAR(45) DEFAULT NULL, '
                .'context_json JSON DEFAULT NULL, '
                .'INDEX idx_audit_logs_occurred_at (occurred_at), '
                .'INDEX idx_audit_logs_action (action), '
                .'INDEX idx_audit_logs_actor_type (actor_type), '
                .'INDEX idx_audit_logs_actor_user_id (actor_user_id), '
                .'INDEX idx_audit_logs_actor_role_id (actor_role_id), '
                .'INDEX idx_audit_logs_sa_occurred (is_superadmin_event, occurred_at), '
                .'PRIMARY KEY (id)'
                .') DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB',
            );
        } else {
            $this->addSql(
                'CREATE TABLE audit_logs ('
                .'id VARCHAR(36) NOT NULL, '
                .'occurred_at DATETIME NOT NULL, '
                .'action VARCHAR(100) NOT NULL, '
                .'actor_type VARCHAR(24) NOT NULL, '
                .'actor_user_id VARCHAR(36) DEFAULT NULL, '
                .'actor_username VARCHAR(80) DEFAULT NULL, '
                .'actor_role_id VARCHAR(64) DEFAULT NULL, '
                .'actor_role_name VARCHAR(100) DEFAULT NULL, '
                .'is_superadmin_event BOOLEAN DEFAULT 0 NOT NULL, '
                .'target_type VARCHAR(64) DEFAULT NULL, '
                .'target_id VARCHAR(80) DEFAULT NULL, '
                .'ip_address VARCHAR(45) DEFAULT NULL, '
                .'context_json CLOB DEFAULT NULL, '
                .'PRIMARY KEY (id)'
                .')',
            );
            $this->addSql('CREATE INDEX idx_audit_logs_occurred_at ON audit_logs (occurred_at)');
            $this->addSql('CREATE INDEX idx_audit_logs_action ON audit_logs (action)');
            $this->addSql('CREATE INDEX idx_audit_logs_actor_type ON audit_logs (actor_type)');
            $this->addSql('CREATE INDEX idx_audit_logs_actor_user_id ON audit_logs (actor_user_id)');
            $this->addSql('CREATE INDEX idx_audit_logs_actor_role_id ON audit_logs (actor_role_id)');
            $this->addSql('CREATE INDEX idx_audit_logs_sa_occurred ON audit_logs (is_superadmin_event, occurred_at)');
        }
    }

    public function down(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        if ($schemaManager->tablesExist(['audit_logs'])) {
            $this->addSql('DROP TABLE audit_logs');
        }
    }
}
