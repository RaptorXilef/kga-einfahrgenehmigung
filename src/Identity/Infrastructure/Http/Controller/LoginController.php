<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Http\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LoginController extends AbstractController
{
    #[Route('/login', name: 'app_login', methods: ['GET'])]
    public function __invoke(): Response
    {
        return $this->render('identity/login.html.twig');
    }
}
