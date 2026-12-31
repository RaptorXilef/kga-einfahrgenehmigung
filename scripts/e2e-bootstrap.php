<?php

declare(strict_types=1);

/**
 * Starter E2E bootstrap script (`scripts/e2e-bootstrap.php`).
 *
 * Prepares a clean isolated SQLite database at `var/e2e/e2e.sqlite`,
 * executes Doctrine migrations, checks the Vite manifest, and writes
 * deterministic fixture data to `var/e2e/fixture.json`.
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

$migrateCmd = [
    PHP_BINARY,
    $projectRoot.'/bin/console',
    'doctrine:migrations:migrate',
    '--env=test',
    '--no-debug',
    '--no-interaction',
    '--allow-no-migration',
    '--no-ansi',
];

$proc = proc_open($migrateCmd, [STDIN, STDOUT, STDERR], $pipes, $projectRoot);
if (!is_resource($proc)) {
    fwrite(STDERR, "[E2E BOOTSTRAP ERROR] Could not execute doctrine:migrations:migrate.\n");
    exit(1);
}

$exitCode = proc_close($proc);
if ($exitCode !== 0) {
    exit($exitCode);
}

$fixture = [
    'adminEmail' => 'admin@example.test',
    'adminPassword' => 'e2e-placeholder-not-used-in-0b',
    'userEmail' => 'user@example.test',
    'userPassword' => 'e2e-placeholder-not-used-in-0b',
];

$encoded = json_encode($fixture, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
if (!is_string($encoded) || @file_put_contents($e2eDir.'/fixture.json', $encoded."\n") === false) {
    fwrite(STDERR, "[E2E BOOTSTRAP ERROR] Failed to write var/e2e/fixture.json.\n");
    exit(1);
}

exit(0);
