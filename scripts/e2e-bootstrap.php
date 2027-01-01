<?php

declare(strict_types=1);

/**
 * E2E bootstrap script (`scripts/e2e-bootstrap.php`).
 *
 * Prepares a clean isolated SQLite database at `var/e2e/e2e.sqlite`,
 * executes Doctrine migrations, seeds default roles + deterministic E2E users,
 * checks the Vite manifest, and writes `var/e2e/fixture.json`.
 */

$projectRoot = dirname(__DIR__);
chdir($projectRoot);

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

// Seed a deterministic non-admin standard user (role_inspector) into the isolated E2E SQLite DB.
$pdo = new PDO('sqlite:'.$dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$nowUtc = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
$userHash = password_hash($userPassword, PASSWORD_BCRYPT, ['cost' => 4]);

$stmt = $pdo->prepare(
    'INSERT INTO users (id, username, username_normalized, email, password_hash, direct_permissions, is_superadmin, is_active, must_change_password, avatar_path, last_seen_changelog, created_at, updated_at, role_id) '
    .'VALUES (:id, :username, :username_normalized, :email, :password_hash, :direct_permissions, :is_superadmin, :is_active, :must_change_password, :avatar_path, :last_seen_changelog, :created_at, :updated_at, :role_id)',
);
$stmt->execute([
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
    ':created_at' => $nowUtc,
    ':updated_at' => $nowUtc,
    ':role_id' => 'role_inspector',
]);

$fixture = [
    'adminEmail' => $adminEmail,
    'adminPassword' => $adminPassword,
    'userEmail' => $userEmail,
    'userPassword' => $userPassword,
];

$encoded = json_encode($fixture, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
if (!is_string($encoded) || @file_put_contents($e2eDir.'/fixture.json', $encoded."\n") === false) {
    fwrite(STDERR, "[E2E BOOTSTRAP ERROR] Failed to write var/e2e/fixture.json.\n");
    exit(1);
}

exit(0);
