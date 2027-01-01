<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Http\Controller;

use App\Contracts\Audit\CurrentAuditActorProviderInterface;
use App\Contracts\Reporting\PermitPdfRendererInterface;
use App\Permit\Application\OpeningHoursDisplayFormatter;
use App\Permit\Application\PermitAdminInput;
use App\Permit\Application\PermitAdminService;
use App\Permit\Application\PermitAdminValidationException;
use App\Permit\Application\PermitLookupService;
use App\Permit\Application\PermitPdfDataBuilder;
use App\Permit\Domain\PermitCheckEvaluator;
use App\Permit\Domain\PermitDomainException;
use App\Permit\Domain\PermitFinancialCalculator;
use App\Permit\Domain\PermitLifecycleState;
use App\Permit\Domain\PermitPaymentStatus;
use App\Permit\Domain\PermitTemplateCatalog;
use App\Permit\Domain\VehicleType;
use App\Permit\Infrastructure\Persistence\Entity\PermitEntity;
use App\Permit\Infrastructure\Persistence\Repository\PermitListFilter;
use App\Permit\Infrastructure\Persistence\Repository\PermitRepository;
use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Domain\MoneyCents;
use App\SharedKernel\Domain\PermitCode;
use App\SharedKernel\Domain\Time\AppTimezone;
use App\SharedKernel\Infrastructure\Security\StepUpGuardInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class AdminPermitController extends AbstractController
{
    public const string SESSION_SEARCH_KEY = '_kga_permits_search';

    private const string PERMIT_ID_REQUIREMENT = '(?!lookup$|search$|create$)[A-Za-z0-9_-]+';

    public function __construct(
        private readonly PermitRepository $permitRepository,
        private readonly PermitLookupService $lookupService,
        private readonly PermitAdminService $adminService,
        private readonly PermitTemplateCatalog $templateCatalog,
        private readonly PermitCheckEvaluator $checkEvaluator,
        private readonly PermitFinancialCalculator $financialCalculator,
        private readonly OpeningHoursDisplayFormatter $openingHoursFormatter,
        private readonly PermitPdfDataBuilder $pdfDataBuilder,
        private readonly PermitPdfRendererInterface $pdfRenderer,
        private readonly CurrentAuditActorProviderInterface $actorProvider,
        private readonly StepUpGuardInterface $stepUpGuard,
        private readonly ClockInterface $clock,
        #[Autowire(param: 'app.max_plot_number')]
        private readonly int $maxPlotNumber = 1270,
        #[Autowire(param: 'app.timezone')]
        private readonly string $appTimezone = 'Europe/Berlin',
    ) {
    }

    #[IsGranted('permits.view')]
    #[Route('/permits', name: 'app_permits_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $structural = $this->extractStructuralFilters($request->query->all());
        $pageNumber = max(1, $request->query->getInt('page', 1));

        $sessionSearch = '';
        if ($request->hasSession()) {
            $rawSessionSearch = $request->getSession()->get(self::SESSION_SEARCH_KEY, '');
            $sessionSearch = is_string($rawSessionSearch) ? trim($rawSessionSearch) : '';
        }

        $searchCriteria = $this->lookupService->resolveListSearchCriteria($sessionSearch);
        $forceEmpty = $sessionSearch !== '' && !$searchCriteria['hasAny'];

        $filter = new PermitListFilter(
            lifecycleState: $structural['lifecycle_state'] !== '' ? PermitLifecycleState::tryFrom($structural['lifecycle_state']) : null,
            paymentStatus: $structural['payment_status'] !== '' ? PermitPaymentStatus::tryFrom($structural['payment_status']) : null,
            vehicleType: $structural['vehicle_type'] !== '' ? VehicleType::tryFrom($structural['vehicle_type']) : null,
            plotNumber: $searchCriteria['plotNumber'],
            code: $searchCriteria['code'],
            licensePlateBlindIndexes: $searchCriteria['licensePlateBlindIndexes'],
            page: $pageNumber,
            perPage: 25,
            validityWindow: $structural['validity'] !== '' && $structural['validity'] !== 'all' ? $structural['validity'] : null,
            referenceDate: $this->clock->now(),
            emailBlindIndexes: $searchCriteria['emailBlindIndexes'],
            matchAnySearch: $sessionSearch !== '' && $searchCriteria['hasAny'],
            forceEmpty: $forceEmpty,
        );

        $page = $this->permitRepository->findPaginated($filter);
        $now = $this->clock->now();
        $canViewEmails = $this->isGranted('privacy.emails.view');
        $canViewFinance = $this->isGranted('privacy.finance.view');

        $rows = [];
        foreach ($page->items as $permit) {
            $checkResult = $this->checkEvaluator->evaluate(
                permit: $permit->toCheckSnapshot(),
                at: $now,
                includeStaffDetails: true,
            );
            $templateLabel = $this->templateCatalog->has($permit->getTemplateKey())
                ? $this->templateCatalog->get($permit->getTemplateKey())->label
                : $permit->getTemplateKey();

            $rows[] = [
                'permit' => $permit,
                'check_result' => $checkResult,
                'template_label' => $templateLabel,
                'plate_display' => $permit->isAnonymized()
                    ? 'Anonymisiert'
                    : ($permit->getLicensePlate() ?? PermitLookupService::FLEXIBLE_VEHICLE_LABEL),
                'email_display' => $canViewEmails
                    ? $permit->getEmail()
                    : PermitLookupService::maskEmail($permit->getEmail()),
                'price_formatted' => $canViewFinance
                    ? MoneyCents::fromCents($permit->getPriceCents())->toEuroFormatted()
                    : '***',
            ];
        }

        return $this->render('permit/admin_list.html.twig', [
            'rows' => $rows,
            'total_entries' => $page->total,
            'current_page' => min($page->page, $page->totalPages()),
            'total_pages' => $page->totalPages(),
            'filters' => $structural,
            'has_structural_filters' => $this->hasActiveStructuralFilters($structural),
            'active_search' => $sessionSearch,
            'lifecycle_states' => PermitLifecycleState::cases(),
            'payment_statuses' => PermitPaymentStatus::cases(),
            'vehicle_types' => VehicleType::cases(),
            'can_create' => $this->isGranted('permits.create'),
            'can_print' => $this->isGranted('permits.print'),
            'can_view_finance' => $canViewFinance,
            'app_timezone' => $this->appTimezone,
        ]);
    }

    #[IsGranted('permits.view')]
    #[Route('/permits/search', name: 'app_permits_search', methods: ['POST'])]
    public function updateSearch(Request $request): Response
    {
        $structural = $this->extractStructuralFilters($request->request->all());
        $redirectParams = $this->toCleanQueryParams($structural);

        if (!$this->isCsrfTokenValid('permit_list_search', $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Das Sicherheits-Token ist abgelaufen. Bitte versuchen Sie es erneut.');

            return $this->redirectToRoute('app_permits_index', $redirectParams, Response::HTTP_SEE_OTHER);
        }

        $clear = $request->request->getBoolean('clear');
        $query = trim($request->request->getString('query'));

        if ($request->hasSession()) {
            $session = $request->getSession();
            if ($clear || $query === '') {
                $session->remove(self::SESSION_SEARCH_KEY);
            } else {
                $session->set(self::SESSION_SEARCH_KEY, $query);
            }
        }

        return $this->redirectToRoute('app_permits_index', $redirectParams, Response::HTTP_SEE_OTHER);
    }

    #[IsGranted('permits.create')]
    #[Route('/permits/create', name: 'app_permits_create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $todayIso = $this->clock->now()->setTimezone(AppTimezone::default())->format('Y-m-d');
        $formData = [
            'template_key' => 'std_7',
            'vehicle_type' => VehicleType::PKW->value,
            'purpose' => 'privat',
            'valid_from' => $todayIso,
            'valid_until' => $todayIso,
            'plot_number' => '',
            'license_plate' => '',
            'company' => '',
            'first_name' => '',
            'last_name' => '',
            'email' => '',
            'phone' => '',
            'internal_comment' => '',
            'price_euro' => '',
            'initial_payment_status' => 'auto',
        ];
        $errors = [];

        if ($request->isMethod('POST')) {
            $formData = $this->extractFormData($request, true);

            if (!$this->isCsrfTokenValid('permit_admin_create', $request->request->getString('_token'))) {
                $errors[] = 'Das Sicherheits-Token ist abgelaufen. Bitte senden Sie das Formular erneut ab.';
            } else {
                try {
                    $permit = $this->adminService->createManual(
                        input: $this->toAdminInput($formData),
                        actor: $this->actorProvider->currentActor(),
                        ipAddress: $request->getClientIp(),
                    );
                    $this->addFlash('success', sprintf('Genehmigung %s wurde erfolgreich angelegt.', $permit->getCode()));

                    return $this->redirectToRoute('app_permits_show', ['id' => $permit->getId()], Response::HTTP_SEE_OTHER);
                } catch (PermitAdminValidationException $e) {
                    $errors = $e->errors;
                } catch (PermitDomainException $e) {
                    $errors[] = $e->getMessage();
                }
            }
        }

        $response = $this->render('permit/admin_form.html.twig', $this->buildFormViewContext(
            mode: 'create',
            permit: null,
            formData: $formData,
            errors: $errors,
        ));

        if ($errors !== []) {
            $response->setStatusCode(Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $response;
    }

    #[IsGranted('permits.view')]
    #[Route('/permits/{id}', name: 'app_permits_show', requirements: ['id' => self::PERMIT_ID_REQUIREMENT], methods: ['GET'], priority: -10)]
    public function show(string $id, Request $request): Response
    {
        $permit = $this->requirePermit($id);
        $now = $this->clock->now();
        $checkResult = $this->checkEvaluator->evaluate(
            permit: $permit->toCheckSnapshot(),
            at: $now,
            includeStaffDetails: true,
        );

        $templateLabel = $this->templateCatalog->has($permit->getTemplateKey())
            ? $this->templateCatalog->get($permit->getTemplateKey())->label
            : $permit->getTemplateKey();

        $dueDate = $this->financialCalculator->calculateDueDate($permit->getCreatedAt(), $permit->getValidFrom());
        $overdueLevel = $this->financialCalculator->overdueLevel($permit->getPaymentStatus(), $dueDate, $now);

        $wireReference = null;
        if (!$permit->isAnonymized()) {
            $wireReference = $this->financialCalculator->formatWireTransferReference(
                PermitCode::fromString($permit->getCode()),
                $permit->getLastName() ?? '',
                $permit->getFirstName() ?? '',
            );
        }

        $canViewEmails = $this->isGranted('privacy.emails.view');
        $canViewFinance = $this->isGranted('privacy.finance.view');
        $canEdit = $this->isGranted('permits.create')
            && !$permit->isAnonymized()
            && $permit->getLifecycleState()->isActive();
        $canUpdatePayment = ($this->isGranted('finance.mark_paid') || $this->isGranted('permits.manage'))
            && !$permit->isAnonymized()
            && !$permit->getLifecycleState()->isCancelled();
        $canSuspend = $this->isGranted('permits.suspend')
            && !$permit->isAnonymized()
            && $permit->getLifecycleState()->isActive()
            && !$permit->isSuspended();
        $canUnsuspend = $this->isGranted('permits.suspend')
            && !$permit->isAnonymized()
            && $permit->getLifecycleState()->isActive()
            && $permit->isSuspended();
        $canArchive = $this->isGranted('permits.suspend')
            && !$permit->isAnonymized()
            && $permit->getLifecycleState()->isActive();
        $canCancel = $this->isGranted('permits.suspend')
            && !$permit->isAnonymized()
            && $permit->getLifecycleState()->isActive();
        $canAnonymize = $this->isGranted('permits.manage')
            && !$permit->isAnonymized();
        $canPrint = $this->isGranted('permits.print');

        return $this->render('permit/admin_detail.html.twig', [
            'permit' => $permit,
            'check_result' => $checkResult,
            'template_label' => $templateLabel,
            'opening_hours' => $this->openingHoursFormatter->formatBlocks($checkResult->openingHours),
            'holidays' => $this->openingHoursFormatter->formatHolidays($checkResult->holidaysInPeriod),
            'due_date' => $dueDate,
            'overdue_level' => $overdueLevel,
            'wire_reference' => $wireReference,
            'plate_display' => $permit->isAnonymized()
                ? 'Anonymisiert'
                : ($permit->getLicensePlate() ?? PermitLookupService::FLEXIBLE_VEHICLE_LABEL),
            'email_display' => $canViewEmails
                ? $permit->getEmail()
                : PermitLookupService::maskEmail($permit->getEmail()),
            'price_formatted' => $canViewFinance
                ? MoneyCents::fromCents($permit->getPriceCents())->toEuroFormatted()
                : '***',
            'discount_formatted' => $canViewFinance
                ? MoneyCents::fromCents($permit->getDiscountCents())->toEuroFormatted()
                : '***',
            'can_edit' => $canEdit,
            'can_update_payment' => $canUpdatePayment,
            'can_mark_paid' => $canUpdatePayment && !$permit->getPaymentStatus()->isSettled(),
            'can_mark_unpaid' => $canUpdatePayment && in_array($permit->getPaymentStatus(), [PermitPaymentStatus::PAID, PermitPaymentStatus::WAIVED], true),
            'can_waive_payment' => $canUpdatePayment && !$permit->getPaymentStatus()->isSettled(),
            'can_suspend' => $canSuspend,
            'can_unsuspend' => $canUnsuspend,
            'can_archive' => $canArchive,
            'can_cancel' => $canCancel,
            'can_anonymize' => $canAnonymize,
            'can_print' => $canPrint,
            'step_up_active' => $this->stepUpGuard->isVerified($request),
            'app_timezone' => $this->appTimezone,
        ]);
    }

    #[IsGranted('permits.create')]
    #[Route('/permits/{id}/edit', name: 'app_permits_edit', requirements: ['id' => self::PERMIT_ID_REQUIREMENT], methods: ['GET', 'POST'], priority: -10)]
    public function edit(string $id, Request $request): Response
    {
        $permit = $this->requirePermit($id);

        if ($permit->isAnonymized() || !$permit->getLifecycleState()->isActive()) {
            $this->addFlash('warning', 'Diese Genehmigung kann im aktuellen Status nicht bearbeitet werden.');

            return $this->redirectToRoute('app_permits_show', ['id' => $permit->getId()], Response::HTTP_SEE_OTHER);
        }

        $berlinTz = AppTimezone::default();
        $purposeKey = $this->resolvePurposeKey($permit->getPurpose());
        $formData = [
            'template_key' => $permit->getTemplateKey(),
            'vehicle_type' => $permit->getVehicleType()->value,
            'purpose' => $purposeKey,
            'valid_from' => $permit->getValidFrom()->setTimezone($berlinTz)->format('Y-m-d'),
            'valid_until' => $permit->getValidUntil()->setTimezone($berlinTz)->format('Y-m-d'),
            'plot_number' => $permit->getPlotNumber() ?? '',
            'license_plate' => $permit->getLicensePlate() ?? '',
            'company' => $permit->getCompany() ?? '',
            'first_name' => $permit->getFirstName() ?? '',
            'last_name' => $permit->getLastName() ?? '',
            'email' => $permit->getEmail() ?? '',
            'phone' => $permit->getPhone() ?? '',
            'internal_comment' => $permit->getInternalComment() ?? '',
            'price_euro' => number_format($permit->getPriceCents() / 100, 2, ',', ''),
            'initial_payment_status' => $permit->getPaymentStatus()->value,
        ];
        $errors = [];

        if ($request->isMethod('POST')) {
            $formData = $this->extractFormData($request, false);

            if (!$this->isCsrfTokenValid('permit_admin_edit_'.$permit->getId(), $request->request->getString('_token'))) {
                $errors[] = 'Das Sicherheits-Token ist abgelaufen. Bitte senden Sie das Formular erneut ab.';
            } else {
                try {
                    $this->adminService->update(
                        permit: $permit,
                        input: $this->toAdminInput($formData),
                        actor: $this->actorProvider->currentActor(),
                        ipAddress: $request->getClientIp(),
                    );
                    $this->addFlash('success', sprintf('Genehmigung %s wurde aktualisiert.', $permit->getCode()));

                    return $this->redirectToRoute('app_permits_show', ['id' => $permit->getId()], Response::HTTP_SEE_OTHER);
                } catch (PermitAdminValidationException $e) {
                    $errors = $e->errors;
                } catch (PermitDomainException $e) {
                    $errors[] = $e->getMessage();
                }
            }
        }

        $response = $this->render('permit/admin_form.html.twig', $this->buildFormViewContext(
            mode: 'edit',
            permit: $permit,
            formData: $formData,
            errors: $errors,
        ));

        if ($errors !== []) {
            $response->setStatusCode(Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $response;
    }

    #[Route('/permits/{id}/payment', name: 'app_permits_payment', requirements: ['id' => self::PERMIT_ID_REQUIREMENT], methods: ['POST'], priority: -10)]
    public function updatePayment(string $id, Request $request): Response
    {
        if (!$this->isGranted('finance.mark_paid') && !$this->isGranted('permits.manage')) {
            throw new AccessDeniedHttpException('Keine Berechtigung fuer Zahlungsstatus-Aenderungen.');
        }

        $permit = $this->requirePermit($id);
        $this->assertValidCsrf('permit_payment_'.$permit->getId(), $request->request->getString('_token'));

        $targetStatus = trim($request->request->getString('status'));

        try {
            $this->adminService->updatePaymentStatus(
                permit: $permit,
                targetStatus: $targetStatus,
                actor: $this->actorProvider->currentActor(),
                ipAddress: $request->getClientIp(),
            );
            $this->addFlash('success', sprintf('Zahlungsstatus wurde auf "%s" aktualisiert.', $permit->getPaymentStatus()->label()));
        } catch (PermitDomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_permits_show', ['id' => $permit->getId()], Response::HTTP_SEE_OTHER);
    }

    #[IsGranted('permits.suspend')]
    #[Route('/permits/{id}/suspend', name: 'app_permits_suspend', requirements: ['id' => self::PERMIT_ID_REQUIREMENT], methods: ['POST'], priority: -10)]
    public function suspend(string $id, Request $request): Response
    {
        $permit = $this->requirePermit($id);
        $this->assertValidCsrf('permit_suspend_'.$permit->getId(), $request->request->getString('_token'));

        $reason = $request->request->getString('reason');

        try {
            $this->adminService->suspend(
                permit: $permit,
                reason: $reason,
                actor: $this->actorProvider->currentActor(),
                ipAddress: $request->getClientIp(),
            );
            $this->addFlash('warning', sprintf('Genehmigung %s wurde gesperrt.', $permit->getCode()));
        } catch (PermitDomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_permits_show', ['id' => $permit->getId()], Response::HTTP_SEE_OTHER);
    }

    #[IsGranted('permits.suspend')]
    #[Route('/permits/{id}/unsuspend', name: 'app_permits_unsuspend', requirements: ['id' => self::PERMIT_ID_REQUIREMENT], methods: ['POST'], priority: -10)]
    public function unsuspend(string $id, Request $request): Response
    {
        $permit = $this->requirePermit($id);
        $this->assertValidCsrf('permit_unsuspend_'.$permit->getId(), $request->request->getString('_token'));

        try {
            $this->adminService->unsuspend(
                permit: $permit,
                actor: $this->actorProvider->currentActor(),
                ipAddress: $request->getClientIp(),
            );
            $this->addFlash('success', sprintf('Sperre fuer Genehmigung %s wurde aufgehoben.', $permit->getCode()));
        } catch (PermitDomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_permits_show', ['id' => $permit->getId()], Response::HTTP_SEE_OTHER);
    }

    #[IsGranted('permits.suspend')]
    #[Route('/permits/{id}/archive', name: 'app_permits_archive', requirements: ['id' => self::PERMIT_ID_REQUIREMENT], methods: ['POST'], priority: -10)]
    public function archive(string $id, Request $request): Response
    {
        $permit = $this->requirePermit($id);
        $this->assertValidCsrf('permit_archive_'.$permit->getId(), $request->request->getString('_token'));

        try {
            $this->adminService->archive(
                permit: $permit,
                actor: $this->actorProvider->currentActor(),
                ipAddress: $request->getClientIp(),
            );
            $this->addFlash('success', sprintf('Genehmigung %s wurde archiviert.', $permit->getCode()));
        } catch (PermitDomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_permits_show', ['id' => $permit->getId()], Response::HTTP_SEE_OTHER);
    }

    #[IsGranted('permits.suspend')]
    #[Route('/permits/{id}/cancel', name: 'app_permits_cancel', requirements: ['id' => self::PERMIT_ID_REQUIREMENT], methods: ['POST'], priority: -10)]
    public function cancel(string $id, Request $request): Response
    {
        $permit = $this->requirePermit($id);
        $this->assertValidCsrf('permit_cancel_'.$permit->getId(), $request->request->getString('_token'));

        $stepUpRedirect = $this->stepUpGuard->requireOrRedirect(
            $request,
            $this->generateUrl('app_permits_show', ['id' => $permit->getId()]),
        );
        if ($stepUpRedirect !== null) {
            return $stepUpRedirect;
        }

        try {
            $this->adminService->cancel(
                permit: $permit,
                actor: $this->actorProvider->currentActor(),
                ipAddress: $request->getClientIp(),
            );
            $this->addFlash('warning', sprintf('Genehmigung %s wurde storniert.', $permit->getCode()));
        } catch (PermitDomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_permits_show', ['id' => $permit->getId()], Response::HTTP_SEE_OTHER);
    }

    #[IsGranted('permits.manage')]
    #[Route('/permits/{id}/anonymize', name: 'app_permits_anonymize', requirements: ['id' => self::PERMIT_ID_REQUIREMENT], methods: ['POST'], priority: -10)]
    public function anonymize(string $id, Request $request): Response
    {
        $permit = $this->requirePermit($id);
        $this->assertValidCsrf('permit_anonymize_'.$permit->getId(), $request->request->getString('_token'));

        $stepUpRedirect = $this->stepUpGuard->requireOrRedirect(
            $request,
            $this->generateUrl('app_permits_show', ['id' => $permit->getId()]),
        );
        if ($stepUpRedirect !== null) {
            return $stepUpRedirect;
        }

        try {
            $this->adminService->anonymize(
                permit: $permit,
                actor: $this->actorProvider->currentActor(),
                ipAddress: $request->getClientIp(),
            );
            $this->addFlash('success', sprintf('Genehmigung %s wurde DSGVO-konform anonymisiert.', $permit->getCode()));
        } catch (PermitDomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_permits_show', ['id' => $permit->getId()], Response::HTTP_SEE_OTHER);
    }

    #[IsGranted('permits.print')]
    #[Route('/permits/{id}/pdf', name: 'app_permits_pdf', requirements: ['id' => self::PERMIT_ID_REQUIREMENT], methods: ['GET'], priority: -10)]
    public function pdf(string $id, Request $request): Response
    {
        $permit = $this->requirePermit($id);
        $pdfData = $this->pdfDataBuilder->build($permit, $request->getSchemeAndHttpHost());
        $pdfBytes = $this->pdfRenderer->render($pdfData);
        $safeCode = (string) preg_replace('/[^A-Za-z0-9_-]/', '', $permit->getCode());

        return new Response($pdfBytes, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('inline; filename="Einfahrgenehmigung-%s.pdf"', $safeCode !== '' ? $safeCode : 'Ausweis'),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function requirePermit(string $id): PermitEntity
    {
        $permit = $this->permitRepository->find($id);
        if (!$permit instanceof PermitEntity) {
            throw new NotFoundHttpException('Genehmigung wurde nicht gefunden.');
        }

        return $permit;
    }

    private function assertValidCsrf(string $tokenId, string $submittedToken): void
    {
        if (!$this->isCsrfTokenValid($tokenId, $submittedToken)) {
            throw new AccessDeniedHttpException('Ungueltiges CSRF-Sicherheitstoken.');
        }
    }

    /**
     * @param array<string, mixed> $source
     *
     * @return array{lifecycle_state: string, payment_status: string, vehicle_type: string, validity: string}
     */
    private function extractStructuralFilters(array $source): array
    {
        $rawLifecycle = is_string($source['lifecycle_state'] ?? null) ? trim($source['lifecycle_state']) : '';
        $rawPayment = is_string($source['payment_status'] ?? null) ? trim($source['payment_status']) : '';
        $rawVehicle = is_string($source['vehicle_type'] ?? null) ? trim($source['vehicle_type']) : '';
        $rawValidity = is_string($source['validity'] ?? null) ? trim($source['validity']) : '';

        $lifecycle = PermitLifecycleState::tryFrom($rawLifecycle);
        $payment = PermitPaymentStatus::tryFrom($rawPayment);
        $vehicle = VehicleType::tryFrom($rawVehicle);

        return [
            'lifecycle_state' => $lifecycle !== null ? $lifecycle->value : '',
            'payment_status' => $payment !== null ? $payment->value : '',
            'vehicle_type' => $vehicle !== null ? $vehicle->value : '',
            'validity' => in_array($rawValidity, ['current', 'future', 'expired', 'all'], true) ? $rawValidity : '',
        ];
    }

    /**
     * @param array{lifecycle_state: string, payment_status: string, vehicle_type: string, validity: string} $filters
     */
    private function hasActiveStructuralFilters(array $filters): bool
    {
        return $filters['lifecycle_state'] !== ''
            || $filters['payment_status'] !== ''
            || $filters['vehicle_type'] !== ''
            || ($filters['validity'] !== '' && $filters['validity'] !== 'all');
    }

    /**
     * @param array{lifecycle_state: string, payment_status: string, vehicle_type: string, validity: string} $filters
     *
     * @return array<string, string>
     */
    private function toCleanQueryParams(array $filters): array
    {
        $params = [];
        foreach ($filters as $key => $value) {
            if ($value !== '' && ($key !== 'validity' || $value !== 'all')) {
                $params[$key] = $value;
            }
        }

        return $params;
    }

    /**
     * @return array<string, string>
     */
    private function extractFormData(Request $request, bool $includeInitialPayment): array
    {
        return [
            'template_key' => trim($request->request->getString('template_key', 'std_7')),
            'vehicle_type' => trim($request->request->getString('vehicle_type', VehicleType::PKW->value)),
            'purpose' => trim($request->request->getString('purpose', 'privat')),
            'valid_from' => trim($request->request->getString('valid_from')),
            'valid_until' => trim($request->request->getString('valid_until')),
            'plot_number' => trim($request->request->getString('plot_number')),
            'license_plate' => trim($request->request->getString('license_plate')),
            'company' => trim($request->request->getString('company')),
            'first_name' => trim($request->request->getString('first_name')),
            'last_name' => trim($request->request->getString('last_name')),
            'email' => trim($request->request->getString('email')),
            'phone' => trim($request->request->getString('phone')),
            'internal_comment' => trim($request->request->getString('internal_comment')),
            'price_euro' => trim($request->request->getString('price_euro')),
            'initial_payment_status' => $includeInitialPayment
                ? trim($request->request->getString('initial_payment_status', 'auto'))
                : 'auto',
        ];
    }

    /**
     * @param array<string, string> $formData
     */
    private function toAdminInput(array $formData): PermitAdminInput
    {
        return new PermitAdminInput(
            templateKey: $formData['template_key'],
            vehicleType: $formData['vehicle_type'],
            purpose: $formData['purpose'],
            validFrom: $formData['valid_from'],
            validUntil: $formData['valid_until'],
            plotNumber: $formData['plot_number'],
            licensePlate: $formData['license_plate'],
            company: $formData['company'],
            firstName: $formData['first_name'],
            lastName: $formData['last_name'],
            email: $formData['email'],
            phone: $formData['phone'],
            internalComment: $formData['internal_comment'],
            priceEuro: $formData['price_euro'],
            initialPaymentStatus: $formData['initial_payment_status'],
        );
    }

    /**
     * @param array<string, string> $formData
     * @param list<string>          $errors
     *
     * @return array<string, mixed>
     */
    private function buildFormViewContext(
        string $mode,
        ?PermitEntity $permit,
        array $formData,
        array $errors,
    ): array {
        $selectedTemplate = $this->templateCatalog->has($formData['template_key'])
            ? $this->templateCatalog->get($formData['template_key'])
            : $this->templateCatalog->get('std_7');
        $selectedVehicle = VehicleType::tryFrom($formData['vehicle_type']) ?? VehicleType::PKW;

        return [
            'mode' => $mode,
            'permit' => $permit,
            'form_data' => $formData,
            'errors' => $errors,
            'templates' => $this->templateCatalog->all(),
            'vehicle_types' => VehicleType::cases(),
            'purposes' => PermitAdminService::PURPOSES,
            'max_plot_number' => $this->maxPlotNumber,
            'selected_is_custom' => $selectedTemplate->isCustomDuration(),
            'selected_shows_company' => $selectedVehicle->showsCompany(),
            'selected_requires_plate' => $selectedVehicle->requiresLicensePlate(),
            'csrf_token_id' => $mode === 'edit' && $permit !== null
                ? 'permit_admin_edit_'.$permit->getId()
                : 'permit_admin_create',
        ];
    }

    private function resolvePurposeKey(string $purposeLabel): string
    {
        foreach (PermitAdminService::PURPOSES as $key => $label) {
            if ($label === $purposeLabel || $key === $purposeLabel) {
                return $key;
            }
        }

        return 'privat';
    }
}
