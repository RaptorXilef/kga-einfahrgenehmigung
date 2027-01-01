<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Http\Controller;

use App\Permit\Application\PermitLookupService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('permits.view')]
final class PermitLookupController extends AbstractController
{
    public function __construct(
        private readonly PermitLookupService $lookupService,
        #[Autowire(param: 'app.timezone')]
        private readonly string $appTimezone = 'Europe/Berlin',
    ) {
    }

    #[Route('/permits/lookup', name: 'app_permits_lookup', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('permit/admin_lookup.html.twig', [
            'query' => '',
            'mode' => 'auto',
            'result' => null,
            'masked_emails' => [],
            'can_create' => $this->isGranted('permits.create'),
            'can_print' => $this->isGranted('permits.print'),
            'can_view_emails' => $this->isGranted('privacy.emails.view'),
            'can_view_finance' => $this->isGranted('privacy.finance.view'),
            'app_timezone' => $this->appTimezone,
        ]);
    }

    #[Route('/permits/lookup', name: 'app_permits_lookup_submit', methods: ['POST'])]
    public function search(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('permit_lookup', $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Das Sicherheits-Token ist abgelaufen. Bitte versuchen Sie die Schnellsuche erneut.');

            return $this->redirectToRoute('app_permits_lookup', [], Response::HTTP_SEE_OTHER);
        }

        $rawQuery = trim($request->request->getString('query'));
        $mode = trim($request->request->getString('mode', 'auto'));
        if (!in_array($mode, ['auto', 'plate', 'plot', 'code'], true)) {
            $mode = 'auto';
        }

        $result = $this->lookupService->lookup($rawQuery, $mode);
        $canViewEmails = $this->isGranted('privacy.emails.view');

        $maskedEmails = [];
        foreach ($result->matches as $match) {
            $rawEmail = $match->permit->getEmail();
            $maskedEmails[$match->permit->getId()] = $canViewEmails
                ? $rawEmail
                : PermitLookupService::maskEmail($rawEmail);
        }

        return $this->render('permit/admin_lookup.html.twig', [
            'query' => $rawQuery,
            'mode' => $mode,
            'result' => $result,
            'masked_emails' => $maskedEmails,
            'can_create' => $this->isGranted('permits.create'),
            'can_print' => $this->isGranted('permits.print'),
            'can_view_emails' => $canViewEmails,
            'can_view_finance' => $this->isGranted('privacy.finance.view'),
            'app_timezone' => $this->appTimezone,
        ]);
    }
}
