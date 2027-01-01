<?php

declare(strict_types=1);

/**
 * Reliable Infection runner (`scripts/test-mutation.php`).
 *
 * Disables `opcache.enable_cli` for Infection and its child PHPUnit workers
 * (paired with `bin/phpunit` checking `INFECTION=1`) so Windows shared-memory
 * CLI OPcache cannot serve unmutated or cross-mutant bytecode past
 * `infection/include-interceptor`.
 */

$projectRoot = dirname(__DIR__);
chdir($projectRoot);

$rawArgs = array_slice($argv, 1);
$isDiffMode = false;
$extraArgs = [];

foreach ($rawArgs as $arg) {
    if ($arg === '--diff') {
        $isDiffMode = true;
        continue;
    }
    $extraArgs[] = $arg;
}

$threads = PHP_OS_FAMILY === 'Windows' ? 8 : 12;

$cmd = [
    PHP_BINARY,
    '-d', 'xdebug.mode=off',
    '-d', 'opcache.enable_cli=0',
    '-d', 'pcov.enabled=1',
    '-d', 'pcov.directory=src',
    $projectRoot.'/vendor/bin/infection',
    '--configuration=infection.json5',
];

if ($isDiffMode) {
    $cmd[] = '--git-diff-lines';
    $cmd[] = '--git-diff-base=HEAD';
}

$cmd[] = '--threads='.$threads;
$cmd[] = '--min-msi=80';
$cmd[] = '--min-covered-msi=85';
$cmd[] = '--show-mutations=0';

foreach ($extraArgs as $arg) {
    $cmd[] = $arg;
}

$baseEnv = getenv();
$env = array_merge(is_array($baseEnv) ? $baseEnv : [], [
    'XDEBUG_MODE' => 'off',
]);

$proc = proc_open($cmd, [STDIN, STDOUT, STDERR], $pipes, $projectRoot, $env);
if (!is_resource($proc)) {
    fwrite(STDERR, "[ERROR] Konnte Infection nicht starten.\n");
    exit(1);
}

exit(proc_close($proc));
