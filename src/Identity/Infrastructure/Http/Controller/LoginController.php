<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Http\Controller;

use App\Identity\Infrastructure\Security\SecurityUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class LoginController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function home(): Response
    {
        if ($this->getUser() instanceof SecurityUser) {
            return $this->redirectToRoute('app_dashboard');
        }

        return $this->redirectToRoute('app_login');
    }

    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser() instanceof SecurityUser) {
            return $this->redirectToRoute('app_dashboard');
        }

        $error = $authenticationUtils->getLastAuthenticationError();
        $errorMessage = null;

        if ($error instanceof TooManyLoginAttemptsAuthenticationException) {
            $errorMessage = 'Zu viele fehlgeschlagene Anmeldeversuche. Bitte warten Sie einige Minuten und versuchen Sie es erneut.';
        } elseif ($error instanceof CustomUserMessageAccountStatusException) {
            $errorMessage = $error->getMessageKey();
        } elseif ($error instanceof InvalidCsrfTokenException) {
            $errorMessage = 'Das Sicherheits-Token ist abgelaufen. Bitte versuchen Sie die Anmeldung erneut.';
        } elseif ($error !== null) {
            $errorMessage = 'Benutzername/E-Mail oder Passwort ist ungueltig.';
        }

        return $this->render('identity/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error_message' => $errorMessage,
        ]);
    }
}
