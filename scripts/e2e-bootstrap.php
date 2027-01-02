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
use App\Permit\Domain\PermitBlindIndexContext;
use App\SharedKernel\Domain\EmailAddress;
use App\SharedKernel\Domain\LicensePlate;
use App\SharedKernel\Domain\PlotNumber;
use App\SharedKernel\Domain\Time\AppTimezone;
use App\SharedKernel\Infrastructure\Crypto\Aes256GcmSecretEncryptor;
use App\SharedKernel\Infrastructure\Crypto\HmacBlindIndexService;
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

$resolveEnvVar = static function (string $root, string $varName): string {
    $envValue = getenv($varName);
    if (is_string($envValue) && trim($envValue) !== '') {
        return trim($envValue);
    }

    $envTestFile = $root.'/.env.test';
    if (is_file($envTestFile)) {
        $raw = file_get_contents($envTestFile);
        if (is_string($raw) && trim($raw) !== '') {
            $parsed = (new Dotenv())->parse($raw, $envTestFile);
            if (isset($parsed[$varName]) && trim($parsed[$varName]) !== '') {
                return trim($parsed[$varName]);
            }
        }
    }

    return '';
};

$encryptionKey = $resolveEnvVar($projectRoot, 'APP_ENCRYPTION_KEY');
$blindIndexKey = $resolveEnvVar($projectRoot, 'APP_BLIND_INDEX_KEY');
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
$blindIndex = new HmacBlindIndexService($encryptionKey, '', $blindIndexKey);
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
    'permits' => [
        'id' => '00000000-0000-4000-8000-000000000015',
        'username' => 'admin_permits',
        'email' => 'admin-permits@example.test',
        'password' => $adminPassword,
        'totpSecret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
    ],
    'finance' => [
        'id' => '00000000-0000-4000-8000-000000000016',
        'username' => 'admin_finance',
        'email' => 'admin-finance@example.test',
        'password' => $adminPassword,
        'totpSecret' => 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ',
    ],
    'emailTemplates' => [
        'id' => '00000000-0000-4000-8000-000000000017',
        'username' => 'admin_email_templates',
        'email' => 'admin-email-templates@example.test',
        'password' => $adminPassword,
        'totpSecret' => 'MZXW6YTBOI5W43TBMZXW6YTBOI5W43TB',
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

// Seed 3 realistic encrypted permits with blind indexes so /dashboard, /permits, /permits/lookup & /permits/{id} render real data in E2E.
$berlinToday = new DateTimeImmutable('today', AppTimezone::default());
$insertPermitStmt = $pdo->prepare(
    'INSERT INTO permits (id, code, lifecycle_state, payment_status, is_suspended, suspension_reason, is_anonymized, anonymized_at, template_key, vehicle_type, purpose, valid_from, valid_until, price_cents, voucher_code, discount_cents, first_name, last_name, email, phone, company, license_plate, internal_comment, plot_number, license_plate_blind_index, email_blind_index, agreements_json, paid_at, last_reminder_at, created_at, updated_at) '
    .'VALUES (:id, :code, :lifecycle_state, :payment_status, :is_suspended, :suspension_reason, :is_anonymized, :anonymized_at, :template_key, :vehicle_type, :purpose, :valid_from, :valid_until, :price_cents, :voucher_code, :discount_cents, :first_name, :last_name, :email, :phone, :company, :license_plate, :internal_comment, :plot_number, :license_plate_blind_index, :email_blind_index, :agreements_json, :paid_at, :last_reminder_at, :created_at, :updated_at)',
);

$pkwPlate = LicensePlate::fromString('B-AB 1234');
$pkwEmail = EmailAddress::fromString('anna.e2e@example.test');
$pkwPlot = PlotNumber::fromString('42');
$insertPermitStmt->execute([
    ':id' => '00000000-0000-4000-8000-000000000201',
    ':code' => 'E2E3C001',
    ':lifecycle_state' => 'active',
    ':payment_status' => 'paid',
    ':is_suspended' => 0,
    ':suspension_reason' => null,
    ':is_anonymized' => 0,
    ':anonymized_at' => null,
    ':template_key' => 'std_7',
    ':vehicle_type' => 'pkw',
    ':purpose' => 'Lieferung',
    ':valid_from' => $berlinToday->modify('-1 day')->format('Y-m-d'),
    ':valid_until' => $berlinToday->modify('+5 days')->format('Y-m-d'),
    ':price_cents' => 300,
    ':voucher_code' => null,
    ':discount_cents' => 0,
    ':first_name' => $encryptor->encrypt('Anna'),
    ':last_name' => $encryptor->encrypt('Beispiel'),
    ':email' => $encryptor->encrypt($pkwEmail->toString()),
    ':phone' => $encryptor->encrypt('+49 30 5550101'),
    ':company' => null,
    ':license_plate' => $encryptor->encrypt($pkwPlate->toDisplay()),
    ':internal_comment' => $encryptor->encrypt('E2E Test-Genehmigung PKW'),
    ':plot_number' => $pkwPlot->toNormalized(),
    ':license_plate_blind_index' => $blindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, $pkwPlate->toNormalized()),
    ':email_blind_index' => $blindIndex->compute(PermitBlindIndexContext::EMAIL, $pkwEmail->toString()),
    ':agreements_json' => '{"agb":true,"privacy":true,"order":true}',
    ':paid_at' => $nowUtc,
    ':last_reminder_at' => null,
    ':created_at' => $nowUtc,
    ':updated_at' => $nowUtc,
]);

$sharingEmail = EmailAddress::fromString('sharing.e2e@example.test');
$insertPermitStmt->execute([
    ':id' => '00000000-0000-4000-8000-000000000202',
    ':code' => 'E2E3C002',
    ':lifecycle_state' => 'active',
    ':payment_status' => 'paid',
    ':is_suspended' => 0,
    ':suspension_reason' => null,
    ':is_anonymized' => 0,
    ':anonymized_at' => null,
    ':template_key' => 'std_14',
    ':vehicle_type' => 'sharing',
    ':purpose' => 'Baumassnahmen (genehmigt)',
    ':valid_from' => $berlinToday->format('Y-m-d'),
    ':valid_until' => $berlinToday->modify('+13 days')->format('Y-m-d'),
    ':price_cents' => 500,
    ':voucher_code' => null,
    ':discount_cents' => 0,
    ':first_name' => $encryptor->encrypt('Bernd'),
    ':last_name' => $encryptor->encrypt('Carsharing'),
    ':email' => $encryptor->encrypt($sharingEmail->toString()),
    ':phone' => null,
    ':company' => $encryptor->encrypt('Miles Mobility'),
    ':license_plate' => null,
    ':internal_comment' => null,
    ':plot_number' => $pkwPlot->toNormalized(),
    ':license_plate_blind_index' => null,
    ':email_blind_index' => $blindIndex->compute(PermitBlindIndexContext::EMAIL, $sharingEmail->toString()),
    ':agreements_json' => '{"agb":true,"privacy":true,"order":true}',
    ':paid_at' => $nowUtc,
    ':last_reminder_at' => null,
    ':created_at' => $nowUtc,
    ':updated_at' => $nowUtc,
]);

$suspendedPlate = LicensePlate::fromString('BAR-XY 99');
$suspendedEmail = EmailAddress::fromString('gesperrt.e2e@example.test');
$suspendedPlot = PlotNumber::fromString('7');
$insertPermitStmt->execute([
    ':id' => '00000000-0000-4000-8000-000000000203',
    ':code' => 'E2E3C003',
    ':lifecycle_state' => 'active',
    ':payment_status' => 'unpaid',
    ':is_suspended' => 1,
    ':suspension_reason' => $encryptor->encrypt('E2E Testsperre'),
    ':is_anonymized' => 0,
    ':anonymized_at' => null,
    ':template_key' => 'std_7',
    ':vehicle_type' => 'pkw',
    ':purpose' => 'Privat / Sonstiges',
    ':valid_from' => $berlinToday->modify('-1 day')->format('Y-m-d'),
    ':valid_until' => $berlinToday->modify('+5 days')->format('Y-m-d'),
    ':price_cents' => 300,
    ':voucher_code' => null,
    ':discount_cents' => 0,
    ':first_name' => $encryptor->encrypt('Clara'),
    ':last_name' => $encryptor->encrypt('Gesperrt'),
    ':email' => $encryptor->encrypt($suspendedEmail->toString()),
    ':phone' => null,
    ':company' => null,
    ':license_plate' => $encryptor->encrypt($suspendedPlate->toDisplay()),
    ':internal_comment' => null,
    ':plot_number' => $suspendedPlot->toNormalized(),
    ':license_plate_blind_index' => $blindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, $suspendedPlate->toNormalized()),
    ':email_blind_index' => $blindIndex->compute(PermitBlindIndexContext::EMAIL, $suspendedEmail->toString()),
    ':agreements_json' => '{"agb":true,"privacy":true,"order":true}',
    ':paid_at' => null,
    ':last_reminder_at' => null,
    ':created_at' => $nowUtc,
    ':updated_at' => $nowUtc,
]);

// Seed Phase 5A Finance E2E permits: year-rollover paid permits (2026-12-31 22:30 UTC -> 2026-12, 2026-12-31 23:15 UTC -> 2027-01) + overdue unpaid permit.
$rollover2026Plate = LicensePlate::fromString('B-FN 2026');
$rollover2026Email = EmailAddress::fromString('rollover2026.e2e@example.test');
$rollover2026Plot = PlotNumber::fromString('101');
$insertPermitStmt->execute([
    ':id' => '00000000-0000-4000-8000-000000000204',
    ':code' => 'E2EFIN26',
    ':lifecycle_state' => 'active',
    ':payment_status' => 'paid',
    ':is_suspended' => 0,
    ':suspension_reason' => null,
    ':is_anonymized' => 0,
    ':anonymized_at' => null,
    ':template_key' => 'std_30',
    ':vehicle_type' => 'pkw',
    ':purpose' => 'Lieferung',
    ':valid_from' => '2026-12-20',
    ':valid_until' => '2027-01-18',
    ':price_cents' => 1000,
    ':voucher_code' => null,
    ':discount_cents' => 0,
    ':first_name' => $encryptor->encrypt('Silvester'),
    ':last_name' => $encryptor->encrypt('Altjahr'),
    ':email' => $encryptor->encrypt($rollover2026Email->toString()),
    ':phone' => null,
    ':company' => null,
    ':license_plate' => $encryptor->encrypt($rollover2026Plate->toDisplay()),
    ':internal_comment' => null,
    ':plot_number' => $rollover2026Plot->toNormalized(),
    ':license_plate_blind_index' => $blindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, $rollover2026Plate->toNormalized()),
    ':email_blind_index' => $blindIndex->compute(PermitBlindIndexContext::EMAIL, $rollover2026Email->toString()),
    ':agreements_json' => '{"agb":true,"privacy":true,"order":true}',
    ':paid_at' => '2026-12-31 22:30:00',
    ':last_reminder_at' => null,
    ':created_at' => '2026-12-20 10:00:00',
    ':updated_at' => '2026-12-31 22:30:00',
]);

$rollover2027Plate = LicensePlate::fromString('B-FN 2027');
$rollover2027Email = EmailAddress::fromString('rollover2027.e2e@example.test');
$rollover2027Plot = PlotNumber::fromString('102');
$insertPermitStmt->execute([
    ':id' => '00000000-0000-4000-8000-000000000205',
    ':code' => 'E2EFIN27',
    ':lifecycle_state' => 'active',
    ':payment_status' => 'paid',
    ':is_suspended' => 0,
    ':suspension_reason' => null,
    ':is_anonymized' => 0,
    ':anonymized_at' => null,
    ':template_key' => 'perm_3',
    ':vehicle_type' => 'lkw',
    ':purpose' => 'Baumassnahmen (genehmigt)',
    ':valid_from' => '2027-01-01',
    ':valid_until' => '2027-03-31',
    ':price_cents' => 5000,
    ':voucher_code' => null,
    ':discount_cents' => 0,
    ':first_name' => $encryptor->encrypt('Neujahr'),
    ':last_name' => $encryptor->encrypt('Einnahmen'),
    ':email' => $encryptor->encrypt($rollover2027Email->toString()),
    ':phone' => null,
    ':company' => $encryptor->encrypt('Bau GmbH'),
    ':license_plate' => $encryptor->encrypt($rollover2027Plate->toDisplay()),
    ':internal_comment' => null,
    ':plot_number' => $rollover2027Plot->toNormalized(),
    ':license_plate_blind_index' => $blindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, $rollover2027Plate->toNormalized()),
    ':email_blind_index' => $blindIndex->compute(PermitBlindIndexContext::EMAIL, $rollover2027Email->toString()),
    ':agreements_json' => '{"agb":true,"privacy":true,"order":true}',
    ':paid_at' => '2026-12-31 23:15:00',
    ':last_reminder_at' => null,
    ':created_at' => '2026-12-31 23:05:00',
    ':updated_at' => '2026-12-31 23:15:00',
]);

$overduePlate = LicensePlate::fromString('B-FN 999');
$overdueEmail = EmailAddress::fromString('overdue.e2e@example.test');
$overduePlot = PlotNumber::fromString('103');
$overdueCreatedUtc = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('-30 days')->format('Y-m-d H:i:s');
$insertPermitStmt->execute([
    ':id' => '00000000-0000-4000-8000-000000000206',
    ':code' => 'E2EFINOD',
    ':lifecycle_state' => 'active',
    ':payment_status' => 'unpaid',
    ':is_suspended' => 0,
    ':suspension_reason' => null,
    ':is_anonymized' => 0,
    ':anonymized_at' => null,
    ':template_key' => 'std_14',
    ':vehicle_type' => 'pkw',
    ':purpose' => 'Lieferung',
    ':valid_from' => $berlinToday->modify('-20 days')->format('Y-m-d'),
    ':valid_until' => $berlinToday->modify('-7 days')->format('Y-m-d'),
    ':price_cents' => 500,
    ':voucher_code' => null,
    ':discount_cents' => 0,
    ':first_name' => $encryptor->encrypt('Offen'),
    ':last_name' => $encryptor->encrypt('Ueberfaellig'),
    ':email' => $encryptor->encrypt($overdueEmail->toString()),
    ':phone' => null,
    ':company' => null,
    ':license_plate' => $encryptor->encrypt($overduePlate->toDisplay()),
    ':internal_comment' => null,
    ':plot_number' => $overduePlot->toNormalized(),
    ':license_plate_blind_index' => $blindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, $overduePlate->toNormalized()),
    ':email_blind_index' => $blindIndex->compute(PermitBlindIndexContext::EMAIL, $overdueEmail->toString()),
    ':agreements_json' => '{"agb":true,"privacy":true,"order":true}',
    ':paid_at' => null,
    ':last_reminder_at' => null,
    ':created_at' => $overdueCreatedUtc,
    ':updated_at' => $overdueCreatedUtc,
]);

// Seed 2 realistic vouchers so /vouchers renders populated rows and / live voucher preview can be verified in E2E.
$insertVoucherStmt = $pdo->prepare(
    'INSERT INTO vouchers (id, code, discount_type, discount_value, max_uses, used_count, valid_from, valid_until, allowed_template_key, is_active, note, created_by_user_id, created_at, updated_at) '
    .'VALUES (:id, :code, :discount_type, :discount_value, :max_uses, :used_count, :valid_from, :valid_until, :allowed_template_key, :is_active, :note, :created_by_user_id, :created_at, :updated_at)',
);
$insertVoucherStmt->execute([
    ':id' => '00000000-0000-4000-8000-000000000301',
    ':code' => 'KGA-TEST-50',
    ':discount_type' => 'percent',
    ':discount_value' => 50,
    ':max_uses' => 25,
    ':used_count' => 2,
    ':valid_from' => null,
    ':valid_until' => null,
    ':allowed_template_key' => null,
    ':is_active' => 1,
    ':note' => 'E2E 50 Prozent Rabattgutschein',
    ':created_by_user_id' => '00000000-0000-4000-8000-000000000011',
    ':created_at' => $nowUtc,
    ':updated_at' => $nowUtc,
]);
$insertVoucherStmt->execute([
    ':id' => '00000000-0000-4000-8000-000000000302',
    ':code' => 'KGA-FREE-100',
    ':discount_type' => 'free',
    ':discount_value' => 0,
    ':max_uses' => 10,
    ':used_count' => 0,
    ':valid_from' => null,
    ':valid_until' => null,
    ':allowed_template_key' => 'std_7',
    ':is_active' => 1,
    ':note' => 'E2E Freigutschein 7 Tage',
    ':created_by_user_id' => '00000000-0000-4000-8000-000000000011',
    ':created_at' => $nowUtc,
    ':updated_at' => $nowUtc,
]);

// Seed deterministic single-use magic-link tokens for anna.e2e@example.test so E2E specs can test /history/access -> /history/overview cleanly.
$historyExpiresUtc = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+2 hours')->format('Y-m-d H:i:s');
$annaEmailBlindIndex = $blindIndex->compute(PermitBlindIndexContext::EMAIL, $pkwEmail->toString());
$historyTokens = [
    'selfServiceToken' => 'e2e4b00000000000000000000000000000000000000000000000000000000001',
    'axeLightToken' => 'e2e4b00000000000000000000000000000000000000000000000000000000002',
    'axeDarkToken' => 'e2e4b00000000000000000000000000000000000000000000000000000000003',
    'mobileToken' => 'e2e4b00000000000000000000000000000000000000000000000000000000004',
];
$insertHistoryTokenStmt = $pdo->prepare(
    'INSERT INTO history_access_tokens (id, token_hash, email_blind_index, expires_at, consumed_at, created_at) '
    .'VALUES (:id, :token_hash, :email_blind_index, :expires_at, :consumed_at, :created_at)',
);
$tokenIdx = 1;
foreach ($historyTokens as $rawHistoryToken) {
    $insertHistoryTokenStmt->execute([
        ':id' => sprintf('00000000-0000-4000-8000-0000000004%02d', $tokenIdx),
        ':token_hash' => hash('sha256', $rawHistoryToken),
        ':email_blind_index' => $annaEmailBlindIndex,
        ':expires_at' => $historyExpiresUtc,
        ':consumed_at' => null,
        ':created_at' => $nowUtc,
    ]);
    ++$tokenIdx;
}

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
        'permits' => [
            'email' => $extraAdmins['permits']['email'],
            'password' => $extraAdmins['permits']['password'],
            'totpSecret' => $extraAdmins['permits']['totpSecret'],
        ],
        'finance' => [
            'email' => $extraAdmins['finance']['email'],
            'password' => $extraAdmins['finance']['password'],
            'totpSecret' => $extraAdmins['finance']['totpSecret'],
        ],
        'emailTemplates' => [
            'email' => $extraAdmins['emailTemplates']['email'],
            'password' => $extraAdmins['emailTemplates']['password'],
            'totpSecret' => $extraAdmins['emailTemplates']['totpSecret'],
        ],
    ],
    'permits' => [
        'activePkwId' => '00000000-0000-4000-8000-000000000201',
        'activePkwCode' => 'E2E3C001',
        'activePkwPlate' => 'B-AB 1234',
        'sharedPlot' => '42',
        'sharingCode' => 'E2E3C002',
        'suspendedCode' => 'E2E3C003',
        'suspendedPlate' => 'BAR-XY 99',
    ],
    'finance' => [
        'rollover2026Code' => 'E2EFIN26',
        'rollover2027Code' => 'E2EFIN27',
        'overduePermitId' => '00000000-0000-4000-8000-000000000206',
        'overduePermitCode' => 'E2EFINOD',
    ],
    'vouchers' => [
        'percentCode' => 'KGA-TEST-50',
        'freeCode' => 'KGA-FREE-100',
    ],
    'history' => [
        'applicantEmail' => $pkwEmail->toString(),
        'permitCode' => 'E2E3C001',
        'selfServiceToken' => $historyTokens['selfServiceToken'],
        'axeLightToken' => $historyTokens['axeLightToken'],
        'axeDarkToken' => $historyTokens['axeDarkToken'],
        'mobileToken' => $historyTokens['mobileToken'],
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
