<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270103000100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 3A: Create permits and pending_permit_verifications tables with blind indexes (MariaDB + SQLite)';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        $isMySql = $this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform;

        if (!$schemaManager->tablesExist(['permits'])) {
            if ($isMySql) {
                $this->addSql(
                    'CREATE TABLE permits ('
                    .'id VARCHAR(36) NOT NULL, '
                    .'code VARCHAR(50) NOT NULL, '
                    .'lifecycle_state VARCHAR(20) NOT NULL, '
                    .'payment_status VARCHAR(20) NOT NULL, '
                    .'is_suspended TINYINT(1) DEFAULT 0 NOT NULL, '
                    .'suspension_reason LONGTEXT DEFAULT NULL, '
                    .'is_anonymized TINYINT(1) DEFAULT 0 NOT NULL, '
                    .'anonymized_at DATETIME DEFAULT NULL, '
                    .'template_key VARCHAR(40) NOT NULL, '
                    .'vehicle_type VARCHAR(20) NOT NULL, '
                    .'purpose VARCHAR(120) NOT NULL, '
                    .'valid_from DATE NOT NULL, '
                    .'valid_until DATE NOT NULL, '
                    .'price_cents INT DEFAULT 0 NOT NULL, '
                    .'voucher_code VARCHAR(50) DEFAULT NULL, '
                    .'discount_cents INT DEFAULT 0 NOT NULL, '
                    .'first_name LONGTEXT DEFAULT NULL, '
                    .'last_name LONGTEXT DEFAULT NULL, '
                    .'email LONGTEXT DEFAULT NULL, '
                    .'phone LONGTEXT DEFAULT NULL, '
                    .'company LONGTEXT DEFAULT NULL, '
                    .'license_plate LONGTEXT DEFAULT NULL, '
                    .'internal_comment LONGTEXT DEFAULT NULL, '
                    .'plot_number VARCHAR(20) DEFAULT NULL, '
                    .'license_plate_blind_index VARCHAR(64) DEFAULT NULL, '
                    .'email_blind_index VARCHAR(64) DEFAULT NULL, '
                    .'agreements_json JSON DEFAULT NULL, '
                    .'paid_at DATETIME DEFAULT NULL, '
                    .'last_reminder_at DATETIME DEFAULT NULL, '
                    .'created_at DATETIME NOT NULL, '
                    .'updated_at DATETIME NOT NULL, '
                    .'UNIQUE INDEX uniq_permits_code (code), '
                    .'INDEX idx_permits_lifecycle_state (lifecycle_state), '
                    .'INDEX idx_permits_payment_status (payment_status), '
                    .'INDEX idx_permits_is_anonymized (is_anonymized), '
                    .'INDEX idx_permits_valid_from (valid_from), '
                    .'INDEX idx_permits_valid_until (valid_until), '
                    .'INDEX idx_permits_plot_number (plot_number), '
                    .'INDEX idx_permits_license_plate_bi (license_plate_blind_index), '
                    .'INDEX idx_permits_email_bi (email_blind_index), '
                    .'INDEX idx_permits_created_at (created_at), '
                    .'INDEX idx_permits_lifecycle_dates (lifecycle_state, valid_from, valid_until), '
                    .'INDEX idx_permits_payment_lifecycle (payment_status, lifecycle_state), '
                    .'INDEX idx_permits_plot_dates (plot_number, lifecycle_state, valid_from, valid_until), '
                    .'PRIMARY KEY (id)'
                    .') DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB',
                );
            } else {
                $this->addSql(
                    'CREATE TABLE permits ('
                    .'id VARCHAR(36) NOT NULL, '
                    .'code VARCHAR(50) NOT NULL, '
                    .'lifecycle_state VARCHAR(20) NOT NULL, '
                    .'payment_status VARCHAR(20) NOT NULL, '
                    .'is_suspended BOOLEAN DEFAULT 0 NOT NULL, '
                    .'suspension_reason CLOB DEFAULT NULL, '
                    .'is_anonymized BOOLEAN DEFAULT 0 NOT NULL, '
                    .'anonymized_at DATETIME DEFAULT NULL, '
                    .'template_key VARCHAR(40) NOT NULL, '
                    .'vehicle_type VARCHAR(20) NOT NULL, '
                    .'purpose VARCHAR(120) NOT NULL, '
                    .'valid_from DATE NOT NULL, '
                    .'valid_until DATE NOT NULL, '
                    .'price_cents INTEGER DEFAULT 0 NOT NULL, '
                    .'voucher_code VARCHAR(50) DEFAULT NULL, '
                    .'discount_cents INTEGER DEFAULT 0 NOT NULL, '
                    .'first_name CLOB DEFAULT NULL, '
                    .'last_name CLOB DEFAULT NULL, '
                    .'email CLOB DEFAULT NULL, '
                    .'phone CLOB DEFAULT NULL, '
                    .'company CLOB DEFAULT NULL, '
                    .'license_plate CLOB DEFAULT NULL, '
                    .'internal_comment CLOB DEFAULT NULL, '
                    .'plot_number VARCHAR(20) DEFAULT NULL, '
                    .'license_plate_blind_index VARCHAR(64) DEFAULT NULL, '
                    .'email_blind_index VARCHAR(64) DEFAULT NULL, '
                    .'agreements_json CLOB DEFAULT NULL, '
                    .'paid_at DATETIME DEFAULT NULL, '
                    .'last_reminder_at DATETIME DEFAULT NULL, '
                    .'created_at DATETIME NOT NULL, '
                    .'updated_at DATETIME NOT NULL, '
                    .'PRIMARY KEY (id)'
                    .')',
                );
                $this->addSql('CREATE UNIQUE INDEX uniq_permits_code ON permits (code)');
                $this->addSql('CREATE INDEX idx_permits_lifecycle_state ON permits (lifecycle_state)');
                $this->addSql('CREATE INDEX idx_permits_payment_status ON permits (payment_status)');
                $this->addSql('CREATE INDEX idx_permits_is_anonymized ON permits (is_anonymized)');
                $this->addSql('CREATE INDEX idx_permits_valid_from ON permits (valid_from)');
                $this->addSql('CREATE INDEX idx_permits_valid_until ON permits (valid_until)');
                $this->addSql('CREATE INDEX idx_permits_plot_number ON permits (plot_number)');
                $this->addSql('CREATE INDEX idx_permits_license_plate_bi ON permits (license_plate_blind_index)');
                $this->addSql('CREATE INDEX idx_permits_email_bi ON permits (email_blind_index)');
                $this->addSql('CREATE INDEX idx_permits_created_at ON permits (created_at)');
                $this->addSql('CREATE INDEX idx_permits_lifecycle_dates ON permits (lifecycle_state, valid_from, valid_until)');
                $this->addSql('CREATE INDEX idx_permits_payment_lifecycle ON permits (payment_status, lifecycle_state)');
                $this->addSql('CREATE INDEX idx_permits_plot_dates ON permits (plot_number, lifecycle_state, valid_from, valid_until)');
            }
        }

        if (!$schemaManager->tablesExist(['pending_permit_verifications'])) {
            if ($isMySql) {
                $this->addSql(
                    'CREATE TABLE pending_permit_verifications ('
                    .'id VARCHAR(36) NOT NULL, '
                    .'token_hash VARCHAR(64) NOT NULL, '
                    .'short_code_hash VARCHAR(64) NOT NULL, '
                    .'stage VARCHAR(16) NOT NULL, '
                    .'plot_number VARCHAR(20) NOT NULL, '
                    .'license_plate_blind_index VARCHAR(64) DEFAULT NULL, '
                    .'email_blind_index VARCHAR(64) NOT NULL, '
                    .'valid_from DATE NOT NULL, '
                    .'valid_until DATE NOT NULL, '
                    .'payload_encrypted LONGTEXT NOT NULL, '
                    .'expires_at DATETIME NOT NULL, '
                    .'verified_at DATETIME DEFAULT NULL, '
                    .'created_at DATETIME NOT NULL, '
                    .'UNIQUE INDEX uniq_ppv_token_hash (token_hash), '
                    .'INDEX idx_ppv_short_code_hash (short_code_hash), '
                    .'INDEX idx_ppv_stage_expires (stage, expires_at), '
                    .'INDEX idx_ppv_collision (plot_number, valid_from, valid_until), '
                    .'INDEX idx_ppv_email_bi (email_blind_index), '
                    .'INDEX idx_ppv_plate_bi (license_plate_blind_index), '
                    .'INDEX idx_ppv_expires_at (expires_at), '
                    .'PRIMARY KEY (id)'
                    .') DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB',
                );
            } else {
                $this->addSql(
                    'CREATE TABLE pending_permit_verifications ('
                    .'id VARCHAR(36) NOT NULL, '
                    .'token_hash VARCHAR(64) NOT NULL, '
                    .'short_code_hash VARCHAR(64) NOT NULL, '
                    .'stage VARCHAR(16) NOT NULL, '
                    .'plot_number VARCHAR(20) NOT NULL, '
                    .'license_plate_blind_index VARCHAR(64) DEFAULT NULL, '
                    .'email_blind_index VARCHAR(64) NOT NULL, '
                    .'valid_from DATE NOT NULL, '
                    .'valid_until DATE NOT NULL, '
                    .'payload_encrypted CLOB NOT NULL, '
                    .'expires_at DATETIME NOT NULL, '
                    .'verified_at DATETIME DEFAULT NULL, '
                    .'created_at DATETIME NOT NULL, '
                    .'PRIMARY KEY (id)'
                    .')',
                );
                $this->addSql('CREATE UNIQUE INDEX uniq_ppv_token_hash ON pending_permit_verifications (token_hash)');
                $this->addSql('CREATE INDEX idx_ppv_short_code_hash ON pending_permit_verifications (short_code_hash)');
                $this->addSql('CREATE INDEX idx_ppv_stage_expires ON pending_permit_verifications (stage, expires_at)');
                $this->addSql('CREATE INDEX idx_ppv_collision ON pending_permit_verifications (plot_number, valid_from, valid_until)');
                $this->addSql('CREATE INDEX idx_ppv_email_bi ON pending_permit_verifications (email_blind_index)');
                $this->addSql('CREATE INDEX idx_ppv_plate_bi ON pending_permit_verifications (license_plate_blind_index)');
                $this->addSql('CREATE INDEX idx_ppv_expires_at ON pending_permit_verifications (expires_at)');
            }
        }
    }

    public function down(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        if ($schemaManager->tablesExist(['pending_permit_verifications'])) {
            $this->addSql('DROP TABLE pending_permit_verifications');
        }
        if ($schemaManager->tablesExist(['permits'])) {
            $this->addSql('DROP TABLE permits');
        }
    }
}
