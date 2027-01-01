<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Http\Controller;

use App\Identity\Infrastructure\Security\SecurityUser;
use App\Identity\Infrastructure\Security\SessionIntegritySubscriber;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class LoginController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function home(Request $request, SessionIntegritySubscriber $sessionIntegrity): Response
    {
        $user = $this->getUser();
        if ($user instanceof SecurityUser) {
            if ($sessionIntegrity->isMfaPending($request, $user)) {
                return $this->redirectToRoute('app_login_2fa');
            }

            return $this->redirectToRoute('app_dashboard');
        }

        return $this->redirectToRoute('app_login');
    }

    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(
        Request $request,
        AuthenticationUtils $authenticationUtils,
        SessionIntegritySubscriber $sessionIntegrity,
    ): Response {
        $user = $this->getUser();
        if ($user instanceof SecurityUser) {
            if ($sessionIntegrity->isMfaPending($request, $user)) {
                return $this->redirectToRoute('app_login_2fa');
            }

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

        $timeoutNotice = $request->query->getString('reason') === 'timeout'
            ? 'Ihre Sitzung wurde wegen Inaktivitaet automatisch beendet. Bitte melden Sie sich erneut an.'
            : null;

        return $this->render('identity/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error_message' => $errorMessage,
            'timeout_notice' => $timeoutNotice,
        ]);
    }
}
