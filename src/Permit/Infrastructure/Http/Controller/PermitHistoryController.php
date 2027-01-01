<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Http\Controller;

use App\Contracts\Reporting\PermitPdfRendererInterface;
use App\Permit\Application\PermitHistoryService;
use App\Permit\Application\PermitPdfDataBuilder;
use App\Permit\Domain\BotProtectionPolicy;
use App\Permit\Domain\PermitCheckEvaluator;
use App\Permit\Domain\PermitCheckSnapshot;
use App\Permit\Domain\PermitCheckStatus;
use App\Permit\Domain\PermitFinancialCalculator;
use App\Permit\Domain\PermitLifecycleState;
use App\Permit\Domain\PermitTemplateCatalog;
use App\Permit\Infrastructure\Persistence\Repository\PermitRepository;
use App\SharedKernel\Domain\ClockInterface;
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

final class PermitHistoryController extends AbstractController
{
    public const string GENERIC_SENT_MESSAGE = 'Falls zu dieser E-Mail-Adresse Genehmigungen vorliegen, wurde ein persoenlicher Zugangslink versendet.';

    public function __construct(
        private readonly PermitHistoryService $historyService,
        private readonly PermitRepository $permitRepository,
        private readonly BotProtectionPolicy $botProtectionPolicy,
        private readonly PermitCheckEvaluator $checkEvaluator,
        private readonly PermitTemplateCatalog $templateCatalog,
        private readonly PermitFinancialCalculator $financialCalculator,
        private readonly PermitPdfDataBuilder $pdfDataBuilder,
        private readonly PermitPdfRendererInterface $pdfRenderer,
        private readonly ClockInterface $clock,
        #[Autowire(service: 'limiter.history_request')]
        private readonly RateLimiterFactoryInterface $historyRequestLimiter,
        #[Autowire(service: 'limiter.history_access')]
        private readonly RateLimiterFactoryInterface $historyAccessLimiter,
        #[Autowire(param: 'app.association_name')]
        private readonly string $associationName,
    ) {
    }

    #[Route('/history', name: 'app_history_request', methods: ['GET'])]
    public function requestForm(Request $request): Response
    {
        $hasActiveSession = $request->hasSession()
            && $this->historyService->resolveActiveSessionBlindIndexes($request->getSession()) !== null;

        return $this->render('permit/history_request.html.twig', [
            'association_name' => $this->associationName,
            'bot_token' => $this->botProtectionPolicy->issueFormToken(),
            'has_active_session' => $hasActiveSession,
            'sent_confirmation' => $request->query->getBoolean('sent'),
            'generic_sent_message' => self::GENERIC_SENT_MESSAGE,
            'error_message' => null,
            'email_value' => '',
        ]);
    }

    #[Route('/history', name: 'app_history_request_submit', methods: ['POST'])]
    public function requestSubmit(Request $request): Response
    {
        $hasActiveSession = $request->hasSession()
            && $this->historyService->resolveActiveSessionBlindIndexes($request->getSession()) !== null;

        if (!$this->isCsrfTokenValid('history_request', $request->request->getString('_token'))) {
            $response = $this->render('permit/history_request.html.twig', [
                'association_name' => $this->associationName,
                'bot_token' => $this->botProtectionPolicy->issueFormToken(),
                'has_active_session' => $hasActiveSession,
                'sent_confirmation' => false,
                'generic_sent_message' => self::GENERIC_SENT_MESSAGE,
                'error_message' => 'Das Sicherheits-Token ist abgelaufen. Bitte senden Sie das Formular erneut ab.',
                'email_value' => trim($request->request->getString('email')),
            ]);
            $response->setStatusCode(Response::HTTP_FORBIDDEN);

            return $response;
        }

        // Unconditional IP rate limit applied identically for existing and non-existing emails (anti-enumeration).
        $limiter = $this->historyRequestLimiter->create($this->ipRateLimitKey($request, 'history_request'));
        if (!$limiter->consume(1)->isAccepted()) {
            $response = $this->render('permit/history_request.html.twig', [
                'association_name' => $this->associationName,
                'bot_token' => $this->botProtectionPolicy->issueFormToken(),
                'has_active_session' => $hasActiveSession,
                'sent_confirmation' => false,
                'generic_sent_message' => self::GENERIC_SENT_MESSAGE,
                'error_message' => 'Zu viele Anfragen in kurzer Zeit. Bitte warten Sie einige Minuten.',
                'email_value' => trim($request->request->getString('email')),
            ]);
            $response->setStatusCode(Response::HTTP_TOO_MANY_REQUESTS);

            return $response;
        }

        // Silent drop on honeypot trigger so bots receive zero oracle feedback.
        if ($this->botProtectionPolicy->isHoneypotTriggered($request->request->getString('hp_contact_website'))) {
            return $this->redirectToRoute('app_history_request', ['sent' => 1], Response::HTTP_SEE_OTHER);
        }

        $botError = $this->botProtectionPolicy->verifyFormToken($request->request->getString('_bot_token'));
        if ($botError !== null) {
            $response = $this->render('permit/history_request.html.twig', [
                'association_name' => $this->associationName,
                'bot_token' => $this->botProtectionPolicy->issueFormToken(),
                'has_active_session' => $hasActiveSession,
                'sent_confirmation' => false,
                'generic_sent_message' => self::GENERIC_SENT_MESSAGE,
                'error_message' => 'Bitte warten Sie einen kurzen Moment und senden Sie das Formular erneut ab.',
                'email_value' => trim($request->request->getString('email')),
            ]);
            $response->setStatusCode(Response::HTTP_UNPROCESSABLE_ENTITY);

            return $response;
        }

        $rawEmail = trim($request->request->getString('email'));
        try {
            $email = EmailAddress::fromString($rawEmail);
        } catch (\InvalidArgumentException) {
            $response = $this->render('permit/history_request.html.twig', [
                'association_name' => $this->associationName,
                'bot_token' => $this->botProtectionPolicy->issueFormToken(),
                'has_active_session' => $hasActiveSession,
                'sent_confirmation' => false,
                'generic_sent_message' => self::GENERIC_SENT_MESSAGE,
                'error_message' => 'Bitte geben Sie eine gueltige E-Mail-Adresse ein.',
                'email_value' => $rawEmail,
            ]);
            $response->setStatusCode(Response::HTTP_UNPROCESSABLE_ENTITY);

            return $response;
        }

        $this->historyService->requestMagicLink(
            $email,
            $request->getSchemeAndHttpHost(),
            $request->getClientIp(),
        );

        // Identical 303 PRG redirect & message regardless of whether permits exist (strict anti-enumeration).
        return $this->redirectToRoute('app_history_request', ['sent' => 1], Response::HTTP_SEE_OTHER);
    }

    #[Route('/history/access', name: 'app_history_access', methods: ['GET'])]
    public function access(Request $request): Response
    {
        $limiter = $this->historyAccessLimiter->create($this->ipRateLimitKey($request, 'history_access'));
        if (!$limiter->consume(1)->isAccepted()) {
            $this->addFlash('danger', 'Zu viele Zugriffsversuche. Bitte warten Sie einige Minuten.');

            return $this->redirectToRoute('app_history_request', [], Response::HTTP_SEE_OTHER);
        }

        $rawToken = $request->query->getString('token');
        $emailBlindIndex = $this->historyService->consumeTokenAtomically($rawToken, $request->getClientIp());

        if ($emailBlindIndex === null) {
            $this->addFlash(
                'danger',
                'Der Zugangslink ist ungueltig, abgelaufen oder wurde bereits verwendet. Bitte fordern Sie einen neuen Link an.',
            );

            return $this->redirectToRoute('app_history_request', [], Response::HTTP_SEE_OTHER);
        }

        $this->historyService->grantSession($request->getSession(), $emailBlindIndex, $request->getClientIp());

        // 303 See Other to clean token-free overview URL so token never lingers in the address bar.
        return $this->redirectToRoute('app_history_overview', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/history/overview', name: 'app_history_overview', methods: ['GET'])]
    public function overview(Request $request): Response
    {
        $sessionBlindIndexes = $request->hasSession()
            ? $this->historyService->resolveActiveSessionBlindIndexes($request->getSession())
            : null;

        if ($sessionBlindIndexes === null) {
            $this->addFlash('info', 'Ihre Sitzung ist abgelaufen oder nicht aktiv. Bitte fordern Sie einen neuen Zugangslink an.');

            return $this->redirectToRoute('app_history_request', [], Response::HTTP_SEE_OTHER);
        }

        $permits = $this->permitRepository->findNonAnonymizedByEmailBlindIndexes($sessionBlindIndexes);
        $now = $this->clock->now();
        $berlinTz = AppTimezone::default();

        $items = [];
        foreach ($permits as $permit) {
            $permitCode = PermitCode::fromString($permit->getCode());
            $snapshot = new PermitCheckSnapshot(
                code: $permitCode,
                lifecycleState: $permit->getLifecycleState(),
                paymentStatus: $permit->getPaymentStatus(),
                isSuspended: $permit->isSuspended(),
                suspensionReason: null,
                internalComment: null,
                templateKey: $permit->getTemplateKey(),
                vehicleType: $permit->getVehicleType(),
                validFrom: $permit->getValidFrom(),
                validUntil: $permit->getValidUntil(),
                plotNumber: $permit->getPlotNumber(),
                licensePlateDisplay: $permit->getLicensePlate(),
                applicantFullName: null,
                company: null,
                email: null,
            );

            $checkResult = $this->checkEvaluator->evaluate($snapshot, $now, false);
            $status = $checkResult->status;

            $validFromLocal = $permit->getValidFrom()->setTimezone($berlinTz);
            $validUntilLocal = $permit->getValidUntil()->setTimezone($berlinTz);
            $templateLabel = $this->templateCatalog->has($permit->getTemplateKey())
                ? $this->templateCatalog->get($permit->getTemplateKey())->label
                : $permit->getTemplateKey();

            $isSettled = $permit->getPaymentStatus()->isSettled();
            $showWireDetails = !$isSettled && $permit->getLifecycleState() === PermitLifecycleState::ACTIVE;
            $wireReference = $showWireDetails
                ? $this->financialCalculator->formatWireTransferReference(
                    $permitCode,
                    $permit->getLastName() ?? '',
                    $permit->getFirstName() ?? '',
                )
                : null;
            $dueDate = $showWireDetails
                ? $this->financialCalculator->calculateDueDate($permit->getCreatedAt(), $validFromLocal)->format('d.m.Y')
                : null;

            $items[] = [
                'id' => $permit->getId(),
                'code' => $permit->getCode(),
                'status_value' => $status->value,
                'status_label' => $status->label(),
                'status_badge_class' => $this->badgeClassForStatus($status),
                'template_label' => $templateLabel,
                'vehicle_type_label' => $permit->getVehicleType()->label(),
                'valid_from' => $validFromLocal->format('d.m.Y'),
                'valid_until' => $validUntilLocal->format('d.m.Y'),
                'plot_number' => $permit->getPlotNumber() ?? '---',
                'license_plate' => $permit->getLicensePlate() ?? 'Wechselndes Fahrzeug',
                'price_formatted' => MoneyCents::fromCents($permit->getPriceCents())->toEuroFormatted(),
                'discount_cents' => $permit->getDiscountCents(),
                'discount_formatted' => MoneyCents::fromCents($permit->getDiscountCents())->toEuroFormatted(),
                'voucher_code' => $permit->getVoucherCode(),
                'payment_status_label' => $permit->getPaymentStatus()->label(),
                'is_payment_settled' => $isSettled,
                'wire_reference' => $wireReference,
                'due_date' => $dueDate,
                'created_at' => $permit->getCreatedAt()->setTimezone($berlinTz)->format('d.m.Y H:i'),
            ];
        }

        $sessionExpiresAt = $this->historyService->resolveSessionExpiresAt($request->getSession());

        return $this->render('permit/history_overview.html.twig', [
            'association_name' => $this->associationName,
            'permits' => $items,
            'session_expires_at' => $sessionExpiresAt?->format('H:i'),
        ]);
    }

    #[Route('/history/pdf/{id}', name: 'app_history_pdf', methods: ['GET'])]
    public function pdf(string $id, Request $request): Response
    {
        $sessionBlindIndexes = $request->hasSession()
            ? $this->historyService->resolveActiveSessionBlindIndexes($request->getSession())
            : null;

        if ($sessionBlindIndexes === null) {
            return new Response('Kein aktiver Zugang fuer diesen PDF-Download.', Response::HTTP_FORBIDDEN, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'no-store, private',
            ]);
        }

        $permit = $this->permitRepository->find($id);
        if ($permit === null || !$this->historyService->assertAuthorizedPermitOwnership($permit, $sessionBlindIndexes)) {
            return new Response('Zugriff auf dieses Dokument nicht gestattet.', Response::HTTP_FORBIDDEN, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'no-store, private',
            ]);
        }

        $dto = $this->pdfDataBuilder->build($permit, $request->getSchemeAndHttpHost());
        $pdfBytes = $this->pdfRenderer->render($dto);
        $safeFilename = preg_replace('/[^A-Za-z0-9_-]/', '', $permit->getCode()) ?: 'genehmigung';

        $this->historyService->auditPdfDownloaded($permit, $request->getClientIp());

        return new Response($pdfBytes, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="einfahrgenehmigung-%s.pdf"', $safeFilename),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    #[Route('/history/logout', name: 'app_history_logout', methods: ['POST'])]
    public function logout(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('history_logout', $request->request->getString('_token'))) {
            return new Response('Ungueltiges Sicherheits-Token.', Response::HTTP_FORBIDDEN, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'no-store, private',
            ]);
        }

        if ($request->hasSession()) {
            $this->historyService->logout($request->getSession(), $request->getClientIp());
        }

        $this->addFlash('success', 'Sie wurden erfolgreich aus Ihrer Genehmigungsuebersicht abgemeldet.');

        return $this->redirectToRoute('app_history_request', [], Response::HTTP_SEE_OTHER);
    }

    private function badgeClassForStatus(PermitCheckStatus $status): string
    {
        return match ($status) {
            PermitCheckStatus::VALID => 'badge-success',
            PermitCheckStatus::REST_TIME, PermitCheckStatus::UNPAID, PermitCheckStatus::FUTURE => 'badge-warning',
            PermitCheckStatus::SUSPENDED, PermitCheckStatus::CANCELLED, PermitCheckStatus::EXPIRED, PermitCheckStatus::NOT_FOUND => 'badge-danger',
        };
    }

    private function ipRateLimitKey(Request $request, string $prefix): string
    {
        $ip = $request->getClientIp() ?? 'unknown';

        return $prefix.':'.hash('sha256', $ip);
    }
}
