<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Http\Controller;

use App\Contracts\Reporting\PermitPdfRendererInterface;
use App\Contracts\Voucher\VoucherRedemptionException;
use App\Permit\Application\OpeningHoursDisplayFormatter;
use App\Permit\Application\PermitPdfDataBuilder;
use App\Permit\Application\PublicPermitVerificationService;
use App\Permit\Domain\OpeningHoursAndHolidayResolver;
use App\Permit\Domain\PermitFinancialCalculator;
use App\Permit\Domain\PermitTemplateCatalog;
use App\Permit\Infrastructure\Persistence\Entity\PermitEntity;
use App\Permit\Infrastructure\Persistence\Repository\PermitRepository;
use App\SharedKernel\Domain\EmailAddress;
use App\SharedKernel\Domain\MoneyCents;
use App\SharedKernel\Domain\PermitCode;
use App\SharedKernel\Domain\Time\AppTimezone;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

final class PermitVerificationController extends AbstractController
{
    public const string SESSION_CONFIRMED_PERMIT_CODE = 'kga_confirmed_permit_code';

    public function __construct(
        private readonly PublicPermitVerificationService $verificationService,
        private readonly PermitRepository $permitRepository,
        private readonly PermitTemplateCatalog $templateCatalog,
        private readonly PermitFinancialCalculator $financialCalculator,
        private readonly OpeningHoursAndHolidayResolver $openingHoursResolver,
        private readonly OpeningHoursDisplayFormatter $openingHoursFormatter,
        private readonly PermitPdfDataBuilder $pdfDataBuilder,
        private readonly PermitPdfRendererInterface $pdfRenderer,
        #[Autowire(service: 'limiter.permit_verify')]
        private readonly RateLimiterFactoryInterface $permitVerifyLimiter,
        #[Autowire(param: 'app.association_name')]
        private readonly string $associationName,
    ) {
    }

    #[Route('/verify', name: 'app_permit_verify', methods: ['GET'])]
    public function verifyGet(Request $request): Response
    {
        $rawToken = $request->query->getString('token');
        if ($rawToken !== '') {
            $limiter = $this->permitVerifyLimiter->create($this->ipRateLimitKey($request));
            if (!$limiter->consume(1)->isAccepted()) {
                $this->addFlash('danger', 'Zu viele Bestaetigungsversuche. Bitte warten Sie einige Minuten.');

                return $this->redirectToRoute('app_permit_verify', [], Response::HTTP_SEE_OTHER);
            }

            try {
                $permit = $this->verificationService->verifyByToken($rawToken);
            } catch (VoucherRedemptionException $e) {
                $this->addFlash('danger', $e->getMessage());

                return $this->redirectToRoute('app_permit_verify', [], Response::HTTP_SEE_OTHER);
            }

            if ($permit === null) {
                $this->addFlash('danger', 'Der Bestaetigungslink ist ungueltig, bereits verwendet oder abgelaufen.');

                return $this->redirectToRoute('app_permit_verify', [], Response::HTTP_SEE_OTHER);
            }

            $session = $request->getSession();
            $session->remove('kga_verify_pending');
            $session->set(self::SESSION_CONFIRMED_PERMIT_CODE, $permit->getCode());

            // 303 See Other to clean token-free confirmation URL (zero PII/token in URL!)
            return $this->redirectToRoute('app_permit_confirmation', [], Response::HTTP_SEE_OTHER);
        }

        $hasPending = $request->hasSession() && (bool) $request->getSession()->get('kga_verify_pending', false);

        return $this->render('permit/verify.html.twig', [
            'association_name' => $this->associationName,
            'has_pending_submission' => $hasPending,
            'error_message' => null,
            'email_value' => '',
        ]);
    }

    #[Route('/verify', name: 'app_permit_verify_submit', methods: ['POST'])]
    public function verifyPost(Request $request): Response
    {
        $limiter = $this->permitVerifyLimiter->create($this->ipRateLimitKey($request));
        if (!$limiter->consume(1)->isAccepted()) {
            $response = $this->render('permit/verify.html.twig', [
                'association_name' => $this->associationName,
                'has_pending_submission' => true,
                'error_message' => 'Zu viele Bestaetigungsversuche. Bitte warten Sie einige Minuten.',
                'email_value' => trim($request->request->getString('email')),
            ]);
            $response->setStatusCode(Response::HTTP_TOO_MANY_REQUESTS);

            return $response;
        }

        if (!$this->isCsrfTokenValid('permit_verify', $request->request->getString('_token'))) {
            $response = $this->render('permit/verify.html.twig', [
                'association_name' => $this->associationName,
                'has_pending_submission' => true,
                'error_message' => 'Das Sicherheits-Token ist abgelaufen. Bitte versuchen Sie es erneut.',
                'email_value' => trim($request->request->getString('email')),
            ]);
            $response->setStatusCode(Response::HTTP_FORBIDDEN);

            return $response;
        }

        $rawEmail = trim($request->request->getString('email'));
        $rawCode = trim($request->request->getString('code'));

        try {
            $email = EmailAddress::fromString($rawEmail);
        } catch (\InvalidArgumentException) {
            $response = $this->render('permit/verify.html.twig', [
                'association_name' => $this->associationName,
                'has_pending_submission' => true,
                'error_message' => 'Bitte geben Sie die E-Mail-Adresse Ihres Antrags an.',
                'email_value' => $rawEmail,
            ]);
            $response->setStatusCode(Response::HTTP_UNPROCESSABLE_ENTITY);

            return $response;
        }

        try {
            $permit = $this->verificationService->verifyByShortCode($email, $rawCode);
        } catch (VoucherRedemptionException $e) {
            $response = $this->render('permit/verify.html.twig', [
                'association_name' => $this->associationName,
                'has_pending_submission' => true,
                'error_message' => $e->getMessage(),
                'email_value' => $rawEmail,
            ]);
            $response->setStatusCode(Response::HTTP_CONFLICT);

            return $response;
        }

        if ($permit === null) {
            $response = $this->render('permit/verify.html.twig', [
                'association_name' => $this->associationName,
                'has_pending_submission' => true,
                'error_message' => 'Der Bestaetigungscode oder die E-Mail-Adresse ist ungueltig bzw. abgelaufen.',
                'email_value' => $rawEmail,
            ]);
            $response->setStatusCode(Response::HTTP_UNPROCESSABLE_ENTITY);

            return $response;
        }

        $session = $request->getSession();
        $session->remove('kga_verify_pending');
        $session->set(self::SESSION_CONFIRMED_PERMIT_CODE, $permit->getCode());

        return $this->redirectToRoute('app_permit_confirmation', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/permit/confirmation', name: 'app_permit_confirmation', methods: ['GET'])]
    public function confirmation(Request $request): Response
    {
        $permit = $this->resolveSessionPermit($request);
        if ($permit === null) {
            $this->addFlash('info', 'Keine aktive Antragsbestaetigung in dieser Sitzung gefunden.');

            return $this->redirectToRoute('app_permit_apply', [], Response::HTTP_SEE_OTHER);
        }

        $berlinTz = AppTimezone::default();
        $validFromLocal = $permit->getValidFrom()->setTimezone($berlinTz);
        $validUntilLocal = $permit->getValidUntil()->setTimezone($berlinTz);
        $templateLabel = $this->templateCatalog->has($permit->getTemplateKey())
            ? $this->templateCatalog->get($permit->getTemplateKey())->label
            : $permit->getTemplateKey();

        $permitCode = PermitCode::fromString($permit->getCode());
        $priceFormatted = MoneyCents::fromCents($permit->getPriceCents())->toEuroFormatted();
        $wireReference = !$permit->getPaymentStatus()->isSettled()
            ? $this->financialCalculator->formatWireTransferReference(
                $permitCode,
                $permit->getLastName() ?? '',
                $permit->getFirstName() ?? '',
            )
            : null;
        $dueDate = !$permit->getPaymentStatus()->isSettled()
            ? $this->financialCalculator->calculateDueDate($permit->getCreatedAt(), $validFromLocal)->format('d.m.Y')
            : null;

        $blocks = $this->openingHoursResolver->openingHoursForDateRange($validFromLocal, $validUntilLocal);
        $holidays = $this->openingHoursResolver->holidaysInRange($validFromLocal, $validUntilLocal);

        return $this->render('permit/confirmation.html.twig', [
            'association_name' => $this->associationName,
            'permit_code' => $permit->getCode(),
            'template_label' => $templateLabel,
            'vehicle_type_label' => $permit->getVehicleType()->label(),
            'valid_from' => $validFromLocal->format('d.m.Y'),
            'valid_until' => $validUntilLocal->format('d.m.Y'),
            'plot_number' => $permit->getPlotNumber() ?? '---',
            'license_plate' => $permit->getLicensePlate() ?? 'Ohne festes Kennzeichen',
            'price_formatted' => $priceFormatted,
            'voucher_code' => $permit->getVoucherCode(),
            'discount_cents' => $permit->getDiscountCents(),
            'discount_formatted' => MoneyCents::fromCents($permit->getDiscountCents())->toEuroFormatted(),
            'base_price_formatted' => MoneyCents::fromCents($permit->getPriceCents() + $permit->getDiscountCents())->toEuroFormatted(),
            'payment_status_label' => $permit->getPaymentStatus()->label(),
            'is_payment_settled' => $permit->getPaymentStatus()->isSettled(),
            'wire_reference' => $wireReference,
            'due_date' => $dueDate,
            'opening_hours' => $this->openingHoursFormatter->formatBlocks($blocks),
            'holidays' => $this->openingHoursFormatter->formatHolidays($holidays),
            'check_url' => $this->generateUrl('app_permit_check', ['code' => $permit->getCode()]),
        ]);
    }

    #[Route('/permit/pdf', name: 'app_permit_pdf', methods: ['GET'])]
    public function pdf(Request $request): Response
    {
        $permit = $this->resolveSessionPermit($request);
        if ($permit === null) {
            return new Response('Genehmigung nicht in der aktuellen Sitzung autorisiert.', Response::HTTP_FORBIDDEN);
        }

        $dto = $this->pdfDataBuilder->build($permit, $request->getSchemeAndHttpHost());
        $pdfBytes = $this->pdfRenderer->render($dto);
        $safeFilename = preg_replace('/[^A-Za-z0-9_-]/', '', $permit->getCode()) ?: 'genehmigung';

        return new Response($pdfBytes, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="einfahrgenehmigung-%s.pdf"', $safeFilename),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function resolveSessionPermit(Request $request): ?PermitEntity
    {
        if (!$request->hasSession()) {
            return null;
        }

        $rawCode = $request->getSession()->get(self::SESSION_CONFIRMED_PERMIT_CODE);
        if (!is_string($rawCode) || trim($rawCode) === '') {
            return null;
        }

        try {
            $code = PermitCode::fromString($rawCode);
        } catch (\InvalidArgumentException) {
            return null;
        }

        return $this->permitRepository->findByCode($code);
    }

    private function ipRateLimitKey(Request $request): string
    {
        $ip = $request->getClientIp() ?? 'unknown';

        return 'verify:'.hash('sha256', $ip);
    }
}
