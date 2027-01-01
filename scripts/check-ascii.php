<?php

declare(strict_types=1);

/**
 * Zero-dependency ASCII validator (`composer check-ascii`).
 *
 * Defaults to scanning `docs/` recursively for `*.md` files (skipping hidden directories)
 * or checks explicit file/directory paths passed via CLI arguments.
 *
 * Exit codes:
 * - 0: all checked files contain strictly ASCII characters (TAB, LF, CR, 0x20-0x7E)
 * - 1: one or more non-ASCII violations found
 * - 2: invalid or missing path argument
 */

$projectRoot = dirname(__DIR__);
$args = array_slice($argv, 1);
$targets = $args !== [] ? $args : ['docs'];

/**
 * @param string $path
 *
 * @return string
 */
$normalizeDisplayPath = static function (string $path) use ($projectRoot): string {
    $realRoot = realpath($projectRoot);
    $realPath = realpath($path);
    $normalized = str_replace('\\', '/', $realPath !== false ? $realPath : $path);

    if ($realRoot !== false) {
        $rootPrefix = rtrim(str_replace('\\', '/', $realRoot), '/').'/';
        if (str_starts_with($normalized, $rootPrefix)) {
            return substr($normalized, strlen($rootPrefix));
        }
    }

    return $normalized;
};

/**
 * @param list<string> $inputTargets
 *
 * @return list<string>
 */
$collectFiles = static function (array $inputTargets) use ($projectRoot): array {
    $files = [];
    $seen = [];

    foreach ($inputTargets as $rawTarget) {
        $candidate = $rawTarget;
        if (!file_exists($candidate)) {
            $relativeCandidate = $projectRoot.DIRECTORY_SEPARATOR.$rawTarget;
            if (file_exists($relativeCandidate)) {
                $candidate = $relativeCandidate;
            } else {
                fwrite(STDERR, sprintf("[ERROR] Path not found: %s\n", $rawTarget));
                exit(2);
            }
        }

        if (is_file($candidate)) {
            $real = realpath($candidate);
            $key = $real !== false ? $real : $candidate;
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $files[] = $key;
            }
            continue;
        }

        if (!is_dir($candidate)) {
            fwrite(STDERR, sprintf("[ERROR] Unsupported path type: %s\n", $rawTarget));
            exit(2);
        }

        $dirIterator = new RecursiveDirectoryIterator($candidate, FilesystemIterator::SKIP_DOTS);
        $filterIterator = new RecursiveCallbackFilterIterator(
            $dirIterator,
            static function (SplFileInfo $current): bool {
                $name = $current->getFilename();
                if ($current->isDir()) {
                    return !str_starts_with($name, '.');
                }

                return $current->isFile() && strtolower($current->getExtension()) === 'md';
            },
        );
        $iterator = new RecursiveIteratorIterator($filterIterator);

        /** @var SplFileInfo $fileInfo */
        foreach ($iterator as $fileInfo) {
            $real = $fileInfo->getRealPath();
            $key = $real !== false ? $real : $fileInfo->getPathname();
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $files[] = $key;
            }
        }
    }

    sort($files, SORT_STRING);

    return $files;
};

$files = $collectFiles($targets);
$violations = 0;

foreach ($files as $filePath) {
    $displayPath = $normalizeDisplayPath($filePath);
    $handle = fopen($filePath, 'rb');
    if ($handle === false) {
        fwrite(STDERR, sprintf("[ERROR] Could not read file: %s\n", $displayPath));
        exit(2);
    }

    $lineNumber = 0;
    while (($line = fgets($handle)) !== false) {
        ++$lineNumber;

        $matchResult = preg_match_all('/[^\x09\x0A\x0D\x20-\x7E]/u', $line, $matches, PREG_OFFSET_CAPTURE);
        if ($matchResult === false) {
            // Invalid UTF-8 byte sequence fallback: report each raw non-ASCII byte.
            $len = strlen($line);
            for ($i = 0; $i < $len; ++$i) {
                $byte = ord($line[$i]);
                if ($byte !== 0x09 && $byte !== 0x0A && $byte !== 0x0D && ($byte < 0x20 || $byte > 0x7E)) {
                    ++$violations;
                    fwrite(STDOUT, sprintf("%s:%d:%d U+%04X\n", $displayPath, $lineNumber, $i + 1, $byte));
                }
            }
            continue;
        }

        if ($matchResult === 0) {
            continue;
        }

        foreach ($matches[0] as [$char, $byteOffset]) {
            ++$violations;
            $prefix = substr($line, 0, (int) $byteOffset);
            $col = mb_strlen($prefix, 'UTF-8') + 1;
            $codePoint = mb_ord($char, 'UTF-8');
            fwrite(STDOUT, sprintf("%s:%d:%d U+%04X\n", $displayPath, $lineNumber, $col, $codePoint));
        }
    }

    fclose($handle);
}

$fileCount = count($files);
if ($violations === 0) {
    fwrite(STDOUT, sprintf("Checked %d files: 0 non-ASCII violations.\n", $fileCount));
    exit(0);
}

fwrite(STDOUT, sprintf("Checked %d files: %d non-ASCII violations.\n", $fileCount, $violations));
exit(1);
