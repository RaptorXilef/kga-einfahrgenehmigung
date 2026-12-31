<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Http\Controller;

use App\SharedKernel\Domain\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HealthController extends AbstractController
{
    public function __construct(
        private readonly ClockInterface $clock,
    ) {
    }

    #[Route('/health', name: 'app_health', methods: ['GET'])]
    public function __invoke(): Response
    {
        return new JsonResponse([
            'status' => 'ok',
            'timestamp' => $this->clock->now()->format(\DateTimeInterface::ATOM),
            'date' => $this->clock->today()->format('Y-m-d'),
        ]);
    }
}
