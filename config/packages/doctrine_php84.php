<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    // DoctrineBundle throws LogicException on PHP < 8.4 when enable_native_lazy_objects is true.
    // Enable it conditionally so PHP 8.3 (CI / shared webhosting) stays compatible while PHP 8.4+ avoids deprecations.
    if (PHP_VERSION_ID < 80400) {
        return;
    }

    $container->extension('doctrine', [
        'orm' => [
            'enable_native_lazy_objects' => true,
        ],
    ]);
};
