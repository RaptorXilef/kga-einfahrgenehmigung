<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Kernel;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Profiler\Profiler;
use Symfony\Component\Routing\RouterInterface;

final class DevWebDebugToolbarTest extends TestCase
{
    public function testProfilerViteRouteIsRegisteredBeforeWildcardAndWdtRenders200InDev(): void
    {
        $devKernel = new Kernel('dev', false);
        $devKernel->boot();

        try {
            $container = $devKernel->getContainer();

            /** @var RouterInterface $router */
            $router = $container->get('router');
            $route = $router->getRouteCollection()->get('_profiler_vite');
            self::assertNotNull($route, 'Route "_profiler_vite" must be registered in dev environment.');
            self::assertSame('/_profiler/vite', $route->getPath());
            $controller = $route->getDefault('_controller');
            self::assertIsString($controller);
            self::assertMatchesRegularExpression(
                '#^Pentatrion\\\\ViteBundle\\\\Controller\\\\ProfilerController::info$#',
                $controller,
            );

            $matched = $router->match('/_profiler/vite');
            self::assertSame('_profiler_vite', $matched['_route'] ?? null);
            self::assertSame('/_profiler/vite', $router->generate('_profiler_vite'));

            // Issue a real GET /login through the dev kernel to collect a profile token
            // including the PentatrionVite data collector, then fetch /_wdt/{token}.
            $loginRequest = Request::create('/login', 'GET');
            $loginResponse = $devKernel->handle($loginRequest);
            $devKernel->terminate($loginRequest, $loginResponse);
            self::assertSame(200, $loginResponse->getStatusCode());

            $token = $loginResponse->headers->get('X-Debug-Token');
            self::assertIsString($token);
            self::assertNotSame('', $token);

            $wdtRequest = Request::create('/_wdt/'.$token, 'GET', ['XDEBUG_IGNORE' => '1']);
            $wdtResponse = $devKernel->handle($wdtRequest);
            $devKernel->terminate($wdtRequest, $wdtResponse);
            self::assertSame(200, $wdtResponse->getStatusCode());

            $wdtHtml = (string) $wdtResponse->getContent();
            self::assertStringContainsString('/_profiler/vite', $wdtHtml);
            self::assertStringContainsString('Vite', $wdtHtml);

            // Clean up the synthetic profile created by this test so var/cache/dev/profiler stays tidy.
            $profiler = $container->get('profiler');
            if ($profiler instanceof Profiler) {
                $profiler->purge();
            }
        } finally {
            $devKernel->shutdown();
        }
    }

    public function testProfilerViteRouteIsNotExposedInTestEnvironment(): void
    {
        $testKernel = new Kernel('test', false);
        $testKernel->boot();

        try {
            /** @var RouterInterface $router */
            $router = $testKernel->getContainer()->get('router');
            self::assertNull(
                $router->getRouteCollection()->get('_profiler_vite'),
                'Route "_profiler_vite" must not be registered outside dev environment.',
            );
        } finally {
            $testKernel->shutdown();
        }
    }
}
