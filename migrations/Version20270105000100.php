<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270105000100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Phase 4A: Create vouchers and voucher_redemptions tables (MariaDB + SQLite)';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        $isMySql = $this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform;

        if (!$schemaManager->tablesExist(['vouchers'])) {
            if ($isMySql) {
                $this->addSql(
                    'CREATE TABLE vouchers ('
                    .'id VARCHAR(36) NOT NULL, '
                    .'code VARCHAR(50) NOT NULL, '
                    .'discount_type VARCHAR(20) NOT NULL, '
                    .'discount_value INT DEFAULT 0 NOT NULL, '
                    .'max_uses INT DEFAULT NULL, '
                    .'used_count INT DEFAULT 0 NOT NULL, '
                    .'valid_from DATE DEFAULT NULL, '
                    .'valid_until DATE DEFAULT NULL, '
                    .'allowed_template_key VARCHAR(40) DEFAULT NULL, '
                    .'is_active TINYINT(1) DEFAULT 1 NOT NULL, '
                    .'note LONGTEXT DEFAULT NULL, '
                    .'created_by_user_id VARCHAR(36) DEFAULT NULL, '
                    .'created_at DATETIME NOT NULL, '
                    .'updated_at DATETIME NOT NULL, '
                    .'UNIQUE INDEX uniq_vouchers_code (code), '
                    .'INDEX idx_vouchers_is_active (is_active), '
                    .'INDEX idx_vouchers_created_at (created_at), '
                    .'PRIMARY KEY (id)'
                    .') DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB',
                );
            } else {
                $this->addSql(
                    'CREATE TABLE vouchers ('
                    .'id VARCHAR(36) NOT NULL, '
                    .'code VARCHAR(50) NOT NULL, '
                    .'discount_type VARCHAR(20) NOT NULL, '
                    .'discount_value INTEGER DEFAULT 0 NOT NULL, '
                    .'max_uses INTEGER DEFAULT NULL, '
                    .'used_count INTEGER DEFAULT 0 NOT NULL, '
                    .'valid_from DATE DEFAULT NULL, '
                    .'valid_until DATE DEFAULT NULL, '
                    .'allowed_template_key VARCHAR(40) DEFAULT NULL, '
                    .'is_active BOOLEAN DEFAULT 1 NOT NULL, '
                    .'note CLOB DEFAULT NULL, '
                    .'created_by_user_id VARCHAR(36) DEFAULT NULL, '
                    .'created_at DATETIME NOT NULL, '
                    .'updated_at DATETIME NOT NULL, '
                    .'PRIMARY KEY (id)'
                    .')',
                );
                $this->addSql('CREATE UNIQUE INDEX uniq_vouchers_code ON vouchers (code)');
                $this->addSql('CREATE INDEX idx_vouchers_is_active ON vouchers (is_active)');
                $this->addSql('CREATE INDEX idx_vouchers_created_at ON vouchers (created_at)');
            }
        }

        if (!$schemaManager->tablesExist(['voucher_redemptions'])) {
            if ($isMySql) {
                $this->addSql(
                    'CREATE TABLE voucher_redemptions ('
                    .'id VARCHAR(36) NOT NULL, '
                    .'voucher_id VARCHAR(36) NOT NULL, '
                    .'permit_id VARCHAR(36) NOT NULL, '
                    .'discount_cents INT DEFAULT 0 NOT NULL, '
                    .'redeemed_at DATETIME NOT NULL, '
                    .'UNIQUE INDEX uniq_vr_permit_id (permit_id), '
                    .'INDEX idx_vr_voucher_id (voucher_id), '
                    .'INDEX idx_vr_redeemed_at (redeemed_at), '
                    .'PRIMARY KEY (id), '
                    .'CONSTRAINT fk_vr_voucher FOREIGN KEY (voucher_id) REFERENCES vouchers (id) ON DELETE CASCADE'
                    .') DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB',
                );
            } else {
                $this->addSql(
                    'CREATE TABLE voucher_redemptions ('
                    .'id VARCHAR(36) NOT NULL, '
                    .'voucher_id VARCHAR(36) NOT NULL, '
                    .'permit_id VARCHAR(36) NOT NULL, '
                    .'discount_cents INTEGER DEFAULT 0 NOT NULL, '
                    .'redeemed_at DATETIME NOT NULL, '
                    .'PRIMARY KEY (id), '
                    .'CONSTRAINT fk_vr_voucher FOREIGN KEY (voucher_id) REFERENCES vouchers (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE'
                    .')',
                );
                $this->addSql('CREATE UNIQUE INDEX uniq_vr_permit_id ON voucher_redemptions (permit_id)');
                $this->addSql('CREATE INDEX idx_vr_voucher_id ON voucher_redemptions (voucher_id)');
                $this->addSql('CREATE INDEX idx_vr_redeemed_at ON voucher_redemptions (redeemed_at)');
            }
        }
    }

    public function down(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        if ($schemaManager->tablesExist(['voucher_redemptions'])) {
            $this->addSql('DROP TABLE voucher_redemptions');
        }
        if ($schemaManager->tablesExist(['vouchers'])) {
            $this->addSql('DROP TABLE vouchers');
        }
    }
}
