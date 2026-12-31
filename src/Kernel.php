<?php

declare(strict_types=1);

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    public function getCacheDir(): string
    {
        if ($this->environment === 'test') {
            $rawToken = $_SERVER['TEST_TOKEN'] ?? $_ENV['TEST_TOKEN'] ?? getenv('TEST_TOKEN');
            if (is_string($rawToken) && trim($rawToken) !== '') {
                $sanitized = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($rawToken)) ?? '';
                if ($sanitized !== '') {
                    return $this->getProjectDir().'/var/cache/test_w'.$sanitized;
                }
            }
        }

        return parent::getCacheDir();
    }
}
