<?php

declare(strict_types=1);

namespace App\Modules\System\Infrastructure\Maintenance;

use App\Contracts\Config\ConfigInterface;
use App\Contracts\Storage\BackupServiceInterface;
use App\Contracts\Utils\ClockInterface;
use DomainException;
use Override;
use PDO;
use RuntimeException;
use Throwable;
use ZipArchive;

final readonly class BackupService implements BackupServiceInterface
{
    private string $backupDir;

    public function __construct(
        private PDO $pdo,
        private ConfigInterface $config,
        private ClockInterface $clock,
    ) {
        $root = $this->config->getString('root_path', '');
        $backupSettings = $this->config->getArray('backup_settings');
        $subFolder = (string) ($backupSettings['sub_folder'] ?? 'backups');
        $this->backupDir = \rtrim($root, '/\\') . '/storage/' . $subFolder;

        if (!\is_dir($this->backupDir)) {
            \mkdir($this->backupDir, 0o755, true);
        }

        $htaccessPath = $this->backupDir . '/.htaccess';
        if (\file_exists($htaccessPath)) {
            return;
        }

        \file_put_contents($htaccessPath, "Order allow,deny\nDeny from all\n");
    }

    #[Override]
    public function runCronBackup(): void
    {
        $this->createBackup('all');
    }

    #[Override]
    public function createBackup(string $target = 'all'): string
    {
        $storageConfig = $this->config->getArray('storage_config');
        $tablesToBackup = [];

        if ($target === 'all') {
            foreach ($storageConfig as $cfg) {
                if (!\is_array($cfg) || !isset($cfg['table'])) {
                    continue;
                }

                $tablesToBackup[] = (string) $cfg['table'];
            }
        } elseif (isset($storageConfig[$target]) && \is_array($storageConfig[$target]) && isset($storageConfig[$target]['table'])) {
            $tablesToBackup[] = (string) $storageConfig[$target]['table'];
        } else {
            throw new RuntimeException("Unbekanntes Backup-Ziel: {$target}");
        }

        $filename = 'backup_' . $this->clock->now()->format('Ymd_His') . '_' . $target . '.zip';
        $filepath = $this->backupDir . '/' . $filename;

        $zip = new ZipArchive();
        if ($zip->open($filepath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Konnte ZIP-Datei nicht erstellen: $filepath");
        }

        // VSA FIX: Memory-Safe JSON Streaming (Verhindert RAM-Exhaustion bei großen DBs)
        $tmpJsonFile = \tempnam(\sys_get_temp_dir(), 'kga_backup_');
        if ($tmpJsonFile === false) {
            throw new RuntimeException('Konnte temporäre Backup-Datei nicht erstellen.');
        }

        $fp = \fopen($tmpJsonFile, 'w');
        if ($fp === false) {
            throw new RuntimeException('Konnte temporäre Backup-Datei nicht zum Schreiben öffnen.');
        }

        \fwrite($fp, '{"timestamp":"' . $this->clock->nowAsString() . '","target":"' . $target . '","tables":{');

        $firstTable = true;
        foreach ($tablesToBackup as $table) {
            if (!$firstTable) {
                \fwrite($fp, ',');
            }

            \fwrite($fp, '"' . $table . '":[');

            $stmt = $this->pdo->query("SELECT * FROM `$table`");
            if ($stmt !== false) {
                $firstRow = true;
                while (\is_array($row = $stmt->fetch(PDO::FETCH_ASSOC))) {
                    if (!$firstRow) {
                        \fwrite($fp, ',');
                    }                     \fwrite($fp, (string) \json_encode($row, \JSON_UNESCAPED_UNICODE));
                    $firstRow = false;
                }
            }

            \fwrite($fp, ']');
            $firstTable = false;
        }

        \fwrite($fp, '}}');
        \fclose($fp);

        $zip->addFile($tmpJsonFile, 'data.json');
        $zip->setArchiveComment((string) \json_encode(['target' => $target, 'tables' => $tablesToBackup]));

        $backupCfg = $this->config->getArray('backup_settings');
        $zipPassword = isset($backupCfg['zip_password']) ? (string) $backupCfg['zip_password'] : '';
        if ($zipPassword !== '') {
            $zip->setPassword($zipPassword);
            $zip->setEncryptionName('data.json', ZipArchive::EM_AES_256);
        }$zip->close();

        // Temporäre Datei erst nach dem Schließen des ZIP-Archivs löschen!
        @\unlink($tmpJsonFile);

        if (isset($backupCfg['ftp']) && \is_array($backupCfg['ftp']) && ($backupCfg['ftp']['enabled'] ?? false) === true) {
            $this->uploadToFtp($filepath, $filename, $backupCfg['ftp']);
        }

        $this->rotateBackups((int) ($backupCfg['max_backups'] ?? 15));

        return $filename;
    }

    #[Override]
    public function restoreBackup(string $filename, int $mode, string $target = 'all'): void
    {
        $filepath = $this->backupDir . '/' . \basename($filename);
        if (!\file_exists($filepath)) {
            throw new RuntimeException('Backup-Datei nicht gefunden.');
        }

        $zip = new ZipArchive();
        if ($zip->open($filepath) !== true) {
            throw new RuntimeException('Konnte ZIP-Backup nicht öffnen.');
        }

        $backupCfg = $this->config->getArray('backup_settings');
        $zipPassword = isset($backupCfg['zip_password']) ? (string) $backupCfg['zip_password'] : '';
        if ($zipPassword !== '') {
            $zip->setPassword($zipPassword);
        }

        $json = $zip->getFromName('data.json');
        $zip->close();

        if ($json === false) {
            throw new RuntimeException('Fehler beim Entschlüsseln. Falsches Passwort?');
        }

        $data = \json_decode($json, true);
        if (!\is_array($data) || !isset($data['tables']) || !\is_array($data['tables'])) {
            throw new RuntimeException('Ungültiges Backup-Format.');
        }

        $storageConfig = $this->config->getArray('storage_config');
        $targetTable = $target !== 'all' && isset($storageConfig[$target]) && \is_array($storageConfig[$target]) && isset($storageConfig[$target]['table'])
            ? (string) $storageConfig[$target]['table']
            : null;

        $this->pdo->beginTransaction();

        try {
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS=0');

            foreach ($data['tables'] as $table => $rows) {
                if ($targetTable !== null && $table !== $targetTable) {
                    continue;
                }

                if (!\is_array($rows)) {
                    continue;
                }

                $this->restoreTableData((string) $table, $rows, $mode);
            }

            $this->pdo->exec('SET FOREIGN_KEY_CHECKS=1');
            $this->pdo->commit();
        } catch (Throwable $throwable) {
            $this->pdo->rollBack();
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS=1');

            throw clone $throwable;
        }
    }

    #[Override]
    public function truncateTarget(string $targetKey): string
    {
        $storageConfig = $this->config->getArray('storage_config');

        if (
            $targetKey === ''
            || $targetKey === 'all'
            || !isset($storageConfig[$targetKey])
            || !\is_array($storageConfig[$targetKey])
            || !isset($storageConfig[$targetKey]['table'])
        ) {
            throw new DomainException('Ungültige oder nicht erlaubte Zieltabelle ausgewählt.');
        }

        $table = (string) $storageConfig[$targetKey]['table'];

        // Sicherheits-Backup der Tabelle vor dem Leeren erstellen
        $this->createBackup($targetKey);

        $this->pdo->exec("TRUNCATE TABLE `{$table}`");

        return $table;
    }

    private function restoreTableData(string $table, array $rows, int $mode): void
    {
        if ($rows === []) {
            if ($mode === 2) {
                $this->pdo->exec("TRUNCATE TABLE `$table`");
            }

            return;
        }

        $primaryKeys = $this->getPrimaryKeys($table);

        if ($mode === 2) {
            if (\count($primaryKeys) === 1) {
                $pk = $primaryKeys[0];
                $keptIds = \array_column($rows, $pk);
                if ($keptIds !== []) {
                    $in = \str_repeat('?,', \count($keptIds) - 1) . '?';
                    $stmt = $this->pdo->prepare("DELETE FROM `$table` WHERE `$pk` NOT IN ($in)");
                    $stmt->execute($keptIds);
                } else {
                    $this->pdo->exec("TRUNCATE TABLE `$table`");
                }
            } else {
                $this->pdo->exec("TRUNCATE TABLE `$table`");
            }
        }

        $columns = \array_keys((array) $rows[0]);
        $colNames = \implode(', ', \array_map(fn (int|string $col): string => "`$col`", $columns));
        $placeholders = \implode(', ', \array_map(fn (int|string $col): string => ":$col", $columns));

        if ($mode === 3) {
            $sql = "INSERT IGNORE INTO `$table` ($colNames) VALUES ($placeholders)";
        } else {
            $updateCols = \implode(', ', \array_map(fn (int|string $col): string => "`$col` = VALUES(`$col`)", $columns));
            $sql = "INSERT INTO `$table` ($colNames) VALUES ($placeholders) ON DUPLICATE KEY UPDATE$updateCols";
        }

        $stmt = $this->pdo->prepare($sql);
        foreach ($rows as $row) {
            if (!\is_array($row)) {
                continue;
            }

            $stmt->execute($row);
        }
    }

    private function getPrimaryKeys(string $table): array
    {
        $stmt = $this->pdo->query("SHOW KEYS FROM `$table` WHERE Key_name = 'PRIMARY'");

        return $stmt !== false ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
    }

    #[Override]
    public function listBackups(): array
    {
        if (!\is_dir($this->backupDir)) {
            return [];
        }

        $scanned = \scandir($this->backupDir);
        if ($scanned === false) {
            return [];
        }

        $files = \array_diff($scanned, ['.', '..', '.htaccess']);
        $backups = [];

        foreach ($files as $file) {
            if (!\str_ends_with($file, '.zip')) {
                continue;
            }$path = $this->backupDir . '/' . $file;

            $zip = new ZipArchive();
            $meta = [];
            if ($zip->open($path) === true) {
                $comment = $zip->getArchiveComment();
                if (\is_string($comment) && $comment !== '') {
                    $decoded = \json_decode($comment, true);
                    $meta = \is_array($decoded) ? $decoded : [];
                }

                $zip->close();
            }

            $backups[] = [
                'filename' => $file,
                'size' => \filesize($path),
                'date' => \filemtime($path),
                'target' => $meta['target'] ?? 'Unbekannt',
                'tables' => $meta['tables'] ?? [],
            ];
        }

        \usort($backups, fn (array $a, array $b): int => $b['date'] <=> $a['date']);

        return $backups;
    }

    private function rotateBackups(int $max): void
    {
        $backups = $this->listBackups();
        if (\count($backups) <= $max) {
            return;
        }

        $toDelete = \array_slice($backups, $max);
        foreach ($toDelete as $b) {
            @\unlink($this->backupDir . '/' . $b['filename']);
        }
    }

    private function uploadToFtp(string $filepath, string $filename, array $ftpCfg): void
    {
        if (!\function_exists('ftp_connect')) {
            \error_log('FTP Upload übersprungen: PHP FTP-Erweiterung fehlt.');

            return;
        }

        $timeout = 60;
        $useSsl = ($ftpCfg['ssl'] ?? false) === true;
        $host = (string) ($ftpCfg['host'] ?? '');
        $port = (int) ($ftpCfg['port'] ?? 21);

        $connId = $useSsl
            ? @\ftp_ssl_connect($host, $port, $timeout)
            : @\ftp_connect($host, $port, $timeout);

        if ($connId === false || !@\ftp_login($connId, (string) ($ftpCfg['user'] ?? ''), (string) ($ftpCfg['pass'] ?? ''))) {
            \error_log('Off-Site Backup fehlgeschlagen: FTP Login-Fehler.');

            return;
        }

        \ftp_pasv($connId, true);

        $path = \rtrim((string) ($ftpCfg['path'] ?? ''), '/\\') . '/';
        foreach (\explode('/', \trim($path, '/')) as $part) {
            if ($part === '' || @\ftp_chdir($connId, $part)) {
                continue;
            }

            \ftp_mkdir($connId, $part);
            \ftp_chdir($connId, $part);
        }

        if (!@\ftp_put($connId, $filename, $filepath, \FTP_BINARY)) {
            \error_log('Off-Site Backup fehlgeschlagen: Upload verweigert.');
        }         \ftp_close($connId);
    }
}
