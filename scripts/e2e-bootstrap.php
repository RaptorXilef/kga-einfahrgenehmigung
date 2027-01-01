<?php

declare(strict_types=1);

/**
 * E2E bootstrap script (`scripts/e2e-bootstrap.php`).
 *
 * Prepares a clean isolated SQLite database at `var/e2e/e2e.sqlite`,
 * executes Doctrine migrations, seeds default roles + deterministic E2E users
 * (with real AES-256-GCM encrypted TOTP secrets for mandatory-MFA Superadmins),
 * checks the Vite manifest, and writes `var/e2e/fixture.json`.
 */

use App\Identity\Domain\RecoveryCodeService;
use App\SharedKernel\Infrastructure\Crypto\Aes256GcmSecretEncryptor;
use Symfony\Component\Dotenv\Dotenv;

$projectRoot = dirname(__DIR__);
chdir($projectRoot);

require $projectRoot.'/vendor/autoload.php';

$e2eDir = $projectRoot.'/var/e2e';
if (!is_dir($e2eDir) && !@mkdir($e2eDir, 0775, true) && !is_dir($e2eDir)) {
    fwrite(STDERR, sprintf("[E2E BOOTSTRAP ERROR] Could not create %s\n", $e2eDir));
    exit(1);
}

$dbPath = $e2eDir.'/e2e.sqlite';
foreach ([$dbPath, $dbPath.'-wal', $dbPath.'-shm', $dbPath.'-journal'] as $artifact) {
    if (is_file($artifact)) {
        @unlink($artifact);
    }
}

$entrypointsCandidates = [
    $projectRoot.'/public/build/.vite/entrypoints.json',
    $projectRoot.'/public/build/entrypoints.json',
];
$hasEntrypoints = false;
foreach ($entrypointsCandidates as $candidate) {
    if (is_file($candidate)) {
        $hasEntrypoints = true;
        break;
    }
}
if (!$hasEntrypoints) {
    fwrite(STDERR, "[E2E BOOTSTRAP ERROR] Vite entrypoints.json missing under public/build/. Run `npm run build` first.\n");
    exit(1);
}

$resolveEncryptionKey = static function (string $root): string {
    $envKey = getenv('APP_ENCRYPTION_KEY');
    if (is_string($envKey) && trim($envKey) !== '') {
        return trim($envKey);
    }

    $envTestFile = $root.'/.env.test';
    if (is_file($envTestFile)) {
        $raw = file_get_contents($envTestFile);
        if (is_string($raw) && trim($raw) !== '') {
            $parsed = (new Dotenv())->parse($raw, $envTestFile);
            if (isset($parsed['APP_ENCRYPTION_KEY']) && trim($parsed['APP_ENCRYPTION_KEY']) !== '') {
                return trim($parsed['APP_ENCRYPTION_KEY']);
            }
        }
    }

    return '';
};

$encryptionKey = $resolveEncryptionKey($projectRoot);
if ($encryptionKey === '') {
    fwrite(STDERR, "[E2E BOOTSTRAP ERROR] APP_ENCRYPTION_KEY missing in environment or .env.test.\n");
    exit(1);
}

$runConsole = static function (array $args, array $extraEnv = []) use ($projectRoot): int {
    $cmd = array_merge([PHP_BINARY, $projectRoot.'/bin/console'], $args);
    $baseEnv = getenv();
    $env = array_merge(is_array($baseEnv) ? $baseEnv : [], $extraEnv);
    $proc = proc_open($cmd, [STDIN, STDOUT, STDERR], $pipes, $projectRoot, $env);
    if (!is_resource($proc)) {
        return 1;
    }

    return proc_close($proc);
};

$migrateExit = $runConsole([
    'doctrine:migrations:migrate',
    '--env=test',
    '--no-debug',
    '--no-interaction',
    '--allow-no-migration',
    '--no-ansi',
]);
if ($migrateExit !== 0) {
    exit($migrateExit);
}

$adminEmail = 'admin@example.test';
$adminPassword = 'TestAdminPassword1234';
$adminTotpSecret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
$userEmail = 'user@example.test';
$userPassword = 'TestUserPassword1234';

$bootstrapExit = $runConsole(
    [
        'app:identity:bootstrap-superadmin',
        '--env=test',
        '--no-debug',
        '--no-interaction',
        '--no-ansi',
        '--username=admin',
        '--email='.$adminEmail,
        '--password-env=E2E_BOOTSTRAP_ADMIN_PW',
    ],
    ['E2E_BOOTSTRAP_ADMIN_PW' => $adminPassword],
);
if ($bootstrapExit !== 0) {
    exit($bootstrapExit);
}

$encryptor = new Aes256GcmSecretEncryptor($encryptionKey);
$pdo = new PDO('sqlite:'.$dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$nowUtc = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');

$adminRecoveryCodes = ['E2E2-ABCD-EFGH', 'E2E2-JKLM-NPQR', 'E2E2-STUV-WXYZ', 'E2E2-2345-6789'];
$adminRecoveryJson = json_encode(RecoveryCodeService::hashCodes($adminRecoveryCodes, 4), JSON_THROW_ON_ERROR);

// Enable real TOTP 2FA on the bootstrapped Superadmin account.
$enableAdminTotpStmt = $pdo->prepare(
    'UPDATE users SET totp_secret_encrypted = :secret, totp_enabled_at = :enabled_at, totp_last_used_slice = NULL, recovery_codes_json = :recovery_json WHERE username_normalized = :username',
);
$enableAdminTotpStmt->execute([
    ':secret' => $encryptor->encrypt($adminTotpSecret),
    ':enabled_at' => $nowUtc,
    ':recovery_json' => $adminRecoveryJson,
    ':username' => 'admin',
]);

$insertUserStmt = $pdo->prepare(
    'INSERT INTO users (id, username, username_normalized, email, password_hash, direct_permissions, is_superadmin, is_active, must_change_password, avatar_path, last_seen_changelog, totp_secret_encrypted, totp_enabled_at, totp_last_used_slice, recovery_codes_json, created_at, updated_at, role_id) '
    .'VALUES (:id, :username, :username_normalized, :email, :password_hash, :direct_permissions, :is_superadmin, :is_active, :must_change_password, :avatar_path, :last_seen_changelog, :totp_secret_encrypted, :totp_enabled_at, :totp_last_used_slice, :recovery_codes_json, :created_at, :updated_at, :role_id)',
);

// Seed dedicated Superadmin accounts with real TOTP for parallel/consecutive E2E specs (avoids 30s TOTP replay collision).
$extraAdmins = [
    'light' => [
        'id' => '00000000-0000-4000-8000-000000000011',
        'username' => 'admin_light',
        'email' => 'admin-light@example.test',
        'password' => $adminPassword,
        'totpSecret' => 'MFRGGZDFMZTWQ2LKMFRGGZDFMZTWQ2LK',
    ],
    'dark' => [
        'id' => '00000000-0000-4000-8000-000000000012',
        'username' => 'admin_dark',
        'email' => 'admin-dark@example.test',
        'password' => $adminPassword,
        'totpSecret' => 'NB2W45DFOIZA45DFNB2W45DFOIZA45DF',
    ],
    'mobile' => [
        'id' => '00000000-0000-4000-8000-000000000013',
        'username' => 'admin_mobile',
        'email' => 'admin-mobile@example.test',
        'password' => $adminPassword,
        'totpSecret' => 'ORSXG5A2ORSXG5A2ORSXG5A2ORSXG5A2',
    ],
    'passkey' => [
        'id' => '00000000-0000-4000-8000-000000000014',
        'username' => 'admin_passkey',
        'email' => 'admin-passkey@example.test',
        'password' => $adminPassword,
        'totpSecret' => 'KRSXG5CTMVRXEZLUKRSXG5CTMVRXEZLU',
    ],
];

$adminHash = password_hash($adminPassword, PASSWORD_BCRYPT, ['cost' => 4]);
foreach ($extraAdmins as $account) {
    $insertUserStmt->execute([
        ':id' => $account['id'],
        ':username' => $account['username'],
        ':username_normalized' => $account['username'],
        ':email' => $account['email'],
        ':password_hash' => $adminHash,
        ':direct_permissions' => '[]',
        ':is_superadmin' => 1,
        ':is_active' => 1,
        ':must_change_password' => 0,
        ':avatar_path' => null,
        ':last_seen_changelog' => null,
        ':totp_secret_encrypted' => $encryptor->encrypt($account['totpSecret']),
        ':totp_enabled_at' => $nowUtc,
        ':totp_last_used_slice' => null,
        ':recovery_codes_json' => $adminRecoveryJson,
        ':created_at' => $nowUtc,
        ':updated_at' => $nowUtc,
        ':role_id' => 'role_admin',
    ]);
}

// Seed a deterministic non-admin standard user (role_inspector, optional MFA not enabled).
$userHash = password_hash($userPassword, PASSWORD_BCRYPT, ['cost' => 4]);
$insertUserStmt->execute([
    ':id' => '00000000-0000-4000-8000-000000000002',
    ':username' => 'inspector',
    ':username_normalized' => 'inspector',
    ':email' => $userEmail,
    ':password_hash' => $userHash,
    ':direct_permissions' => '[]',
    ':is_superadmin' => 0,
    ':is_active' => 1,
    ':must_change_password' => 0,
    ':avatar_path' => null,
    ':last_seen_changelog' => null,
    ':totp_secret_encrypted' => null,
    ':totp_enabled_at' => null,
    ':totp_last_used_slice' => null,
    ':recovery_codes_json' => null,
    ':created_at' => $nowUtc,
    ':updated_at' => $nowUtc,
    ':role_id' => 'role_inspector',
]);

// Seed realistic audit log entries (normal staff + superadmin) so /system/audit-log renders populated rows in E2E.
$insertAuditStmt = $pdo->prepare(
    'INSERT INTO audit_logs (id, occurred_at, action, actor_type, actor_user_id, actor_username, actor_role_id, actor_role_name, is_superadmin_event, target_type, target_id, ip_address, context_json) '
    .'VALUES (:id, :occurred_at, :action, :actor_type, :actor_user_id, :actor_username, :actor_role_id, :actor_role_name, :is_superadmin_event, :target_type, :target_id, :ip_address, :context_json)',
);
$insertAuditStmt->execute([
    ':id' => '00000000-0000-4000-8000-000000000101',
    ':occurred_at' => $nowUtc,
    ':action' => 'auth.login.success',
    ':actor_type' => 'staff',
    ':actor_user_id' => '00000000-0000-4000-8000-000000000002',
    ':actor_username' => 'inspector',
    ':actor_role_id' => 'role_inspector',
    ':actor_role_name' => 'Kontrolle',
    ':is_superadmin_event' => 0,
    ':target_type' => 'user',
    ':target_id' => '00000000-0000-4000-8000-000000000002',
    ':ip_address' => '127.0.0.1',
    ':context_json' => '{"mfa_pending":false,"firewall":"main"}',
]);
$insertAuditStmt->execute([
    ':id' => '00000000-0000-4000-8000-000000000102',
    ':occurred_at' => $nowUtc,
    ':action' => 'role.updated',
    ':actor_type' => 'superadmin',
    ':actor_user_id' => '00000000-0000-4000-8000-000000000011',
    ':actor_username' => 'admin_light',
    ':actor_role_id' => 'role_admin',
    ':actor_role_name' => 'Administrator',
    ':is_superadmin_event' => 1,
    ':target_type' => 'role',
    ':target_id' => 'role_inspector',
    ':ip_address' => '127.0.0.1',
    ':context_json' => '{"name":"Kontrolle","permissions_count":3}',
]);

$fixture = [
    'adminEmail' => $adminEmail,
    'adminPassword' => $adminPassword,
    'adminTotpSecret' => $adminTotpSecret,
    'adminRecoveryCodes' => $adminRecoveryCodes,
    'adminAccounts' => [
        'light' => [
            'email' => $extraAdmins['light']['email'],
            'password' => $extraAdmins['light']['password'],
            'totpSecret' => $extraAdmins['light']['totpSecret'],
        ],
        'dark' => [
            'email' => $extraAdmins['dark']['email'],
            'password' => $extraAdmins['dark']['password'],
            'totpSecret' => $extraAdmins['dark']['totpSecret'],
        ],
        'mobile' => [
            'email' => $extraAdmins['mobile']['email'],
            'password' => $extraAdmins['mobile']['password'],
            'totpSecret' => $extraAdmins['mobile']['totpSecret'],
        ],
        'passkey' => [
            'email' => $extraAdmins['passkey']['email'],
            'password' => $extraAdmins['passkey']['password'],
            'totpSecret' => $extraAdmins['passkey']['totpSecret'],
        ],
    ],
    'userEmail' => $userEmail,
    'userPassword' => $userPassword,
];

$encoded = json_encode($fixture, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
if (!is_string($encoded) || @file_put_contents($e2eDir.'/fixture.json', $encoded."\n") === false) {
    fwrite(STDERR, "[E2E BOOTSTRAP ERROR] Failed to write var/e2e/fixture.json.\n");
    exit(1);
}

exit(0);
