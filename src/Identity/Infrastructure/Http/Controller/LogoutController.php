<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Http\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;

final class LogoutController extends AbstractController
{
    #[Route('/logout', name: 'app_logout', methods: ['POST'])]
    public function __invoke(): never
    {
        throw new \LogicException('Logout wird ueber die Symfony-Security-Firewall verarbeitet.');
    }
}
