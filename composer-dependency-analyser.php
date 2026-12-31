<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

return (new Configuration())
    ->addPathToScan(__DIR__.'/migrations', isDev: false)
    ->addPathToExclude(__DIR__.'/scripts')
    // Required runtime extension for Symfony transliteration and shared hosting compatibility.
    ->ignoreErrorsOnExtension('ext-iconv', [ErrorType::UNUSED_DEPENDENCY])
    // Pre-scaffolded KGA runtime extensions used in upcoming slices (PDF/QR/Crypto/Exports/Uploads).
    ->ignoreErrorsOnExtension('ext-ctype', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnExtension('ext-dom', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnExtension('ext-fileinfo', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnExtension('ext-filter', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnExtension('ext-gd', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnExtension('ext-mbstring', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnExtension('ext-openssl', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnExtension('ext-zip', [ErrorType::UNUSED_DEPENDENCY])
    // Runtime .env loader (bin/console, public/index.php); direct class import only in tests/bootstrap.php.
    ->ignoreErrorsOnPackage('symfony/dotenv', [ErrorType::PROD_DEPENDENCY_ONLY_IN_DEV])
    // Runtime bundles, plugins, and configuration-driven packages without direct PHP symbol imports in src/.
    ->ignoreErrorsOnPackage('doctrine/doctrine-bundle', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('doctrine/doctrine-migrations-bundle', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('pentatrion/vite-bundle', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/apache-pack', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/flex', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/monolog-bundle', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/runtime', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/twig-bundle', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/validator', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/yaml', [ErrorType::UNUSED_DEPENDENCY])
    // Pre-scaffolded KGA packages wired progressively across Phases 1-6 (currently referenced in tests/config).
    ->ignoreErrorsOnPackage('chillerlan/php-qrcode', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('doctrine/collections', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('doctrine/migrations', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('doctrine/orm', [ErrorType::PROD_DEPENDENCY_ONLY_IN_DEV])
    ->ignoreErrorsOnPackage('doctrine/dbal', [ErrorType::PROD_DEPENDENCY_ONLY_IN_DEV])
    ->ignoreErrorsOnPackage('dompdf/dompdf', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('psr/cache', [ErrorType::PROD_DEPENDENCY_ONLY_IN_DEV])
    ->ignoreErrorsOnPackage('psr/log', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/console', [ErrorType::PROD_DEPENDENCY_ONLY_IN_DEV])
    ->ignoreErrorsOnPackage('symfony/html-sanitizer', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/http-client', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/http-client-contracts', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/mailer', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/mime', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/password-hasher', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/security-bundle', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/security-core', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/security-csrf', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/security-http', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/serializer', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/service-contracts', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/uid', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('twig/twig', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('web-auth/cose-lib', [ErrorType::UNUSED_DEPENDENCY])
    ->ignoreErrorsOnPackage('web-auth/webauthn-lib', [ErrorType::UNUSED_DEPENDENCY])
;
