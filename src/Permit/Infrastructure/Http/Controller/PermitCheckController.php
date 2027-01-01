<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Http\Controller;

use App\Permit\Application\OpeningHoursDisplayFormatter;
use App\Permit\Domain\LegacyBoardHmacVerifier;
use App\Permit\Domain\PermitCheckEvaluator;
use App\Permit\Domain\PermitTemplateCatalog;
use App\Permit\Infrastructure\Persistence\Repository\PermitRepository;
use App\SharedKernel\Domain\PermitCode;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

final class PermitCheckController extends AbstractController
{
    public function __construct(
        private readonly PermitRepository $permitRepository,
        private readonly PermitCheckEvaluator $checkEvaluator,
        private readonly LegacyBoardHmacVerifier $legacyBoardHmacVerifier,
        private readonly PermitTemplateCatalog $templateCatalog,
        private readonly OpeningHoursDisplayFormatter $openingHoursFormatter,
        #[Autowire(service: 'limiter.permit_check')]
        private readonly RateLimiterFactoryInterface $permitCheckLimiter,
        #[Autowire(param: 'app.association_name')]
        private readonly string $associationName,
    ) {
    }

    #[Route('/check', name: 'app_permit_check', methods: ['GET'])]
    public function check(Request $request): Response
    {
        $rawCode = trim($request->query->getString('code'));
        $rawToken = $request->query->getString('token');

        if ($rawCode === '') {
            return $this->render('permit/check.html.twig', [
                'association_name' => $this->associationName,
                'has_query' => false,
                'queried_code' => '',
                'result' => null,
                'template_label' => null,
                'opening_hours' => [],
                'holidays' => [],
                'staff_view_source' => null,
                'rate_limited' => false,
            ]);
        }

        $limiter = $this->permitCheckLimiter->create($this->ipRateLimitKey($request));
        if (!$limiter->consume(1)->isAccepted()) {
            $response = $this->render('permit/check.html.twig', [
                'association_name' => $this->associationName,
                'has_query' => true,
                'queried_code' => $rawCode,
                'result' => null,
                'template_label' => null,
                'opening_hours' => [],
                'holidays' => [],
                'staff_view_source' => null,
                'rate_limited' => true,
            ]);
            $response->setStatusCode(Response::HTTP_TOO_MANY_REQUESTS);

            return $response;
        }

        $permit = null;
        $parsedCode = null;
        try {
            $parsedCode = PermitCode::fromString($rawCode);
            // Public /check accepts ONLY exact opaque PermitCode (never license plate lookup!).
            $permit = $this->permitRepository->findByCode($parsedCode);
        } catch (\InvalidArgumentException) {
            $permit = null;
        }

        $hasStaffPermission = $this->isGranted('permits.view');
        $hasValidLegacyHmac = $parsedCode !== null
            && $rawToken !== ''
            && $this->legacyBoardHmacVerifier->verify($parsedCode, $rawToken);

        $includeStaffDetails = $hasStaffPermission || $hasValidLegacyHmac;
        $staffViewSource = $hasStaffPermission ? 'staff' : ($hasValidLegacyHmac ? 'legacy_hmac' : null);

        $result = $this->checkEvaluator->evaluate(
            permit: $permit?->toCheckSnapshot(),
            includeStaffDetails: $includeStaffDetails,
        );

        $templateLabel = null;
        if ($result->templateKey !== null) {
            $templateLabel = $this->templateCatalog->has($result->templateKey)
                ? $this->templateCatalog->get($result->templateKey)->label
                : $result->templateKey;
        }

        return $this->render('permit/check.html.twig', [
            'association_name' => $this->associationName,
            'has_query' => true,
            'queried_code' => $parsedCode?->value() ?? $rawCode,
            'result' => $result,
            'template_label' => $templateLabel,
            'opening_hours' => $this->openingHoursFormatter->formatBlocks($result->openingHours),
            'holidays' => $this->openingHoursFormatter->formatHolidays($result->holidaysInPeriod),
            'staff_view_source' => $staffViewSource,
            'rate_limited' => false,
        ]);
    }

    #[Route('/check', name: 'app_permit_check_submit', methods: ['POST'])]
    public function submitLookup(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('permit_check', $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Das Sicherheits-Token ist abgelaufen. Bitte versuchen Sie es erneut.');

            return $this->redirectToRoute('app_permit_check', [], Response::HTTP_SEE_OTHER);
        }

        $rawCode = trim($request->request->getString('code'));
        if ($rawCode === '') {
            $this->addFlash('warning', 'Bitte geben Sie einen Genehmigungscode ein.');

            return $this->redirectToRoute('app_permit_check', [], Response::HTTP_SEE_OTHER);
        }

        return $this->redirectToRoute('app_permit_check', ['code' => strtoupper($rawCode)], Response::HTTP_SEE_OTHER);
    }

    private function ipRateLimitKey(Request $request): string
    {
        $ip = $request->getClientIp() ?? 'unknown';

        return 'check:'.hash('sha256', $ip);
    }
}
