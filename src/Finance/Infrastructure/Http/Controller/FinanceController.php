<?php

declare(strict_types=1);

namespace App\Finance\Infrastructure\Http\Controller;

use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Contracts\Audit\CurrentAuditActorProviderInterface;
use App\Contracts\Finance\FinanceListFilterDto;
use App\Contracts\Finance\FinanceOperationException;
use App\Contracts\Finance\FinancePermitPortInterface;
use App\Contracts\Reporting\FinanceCsvExporterInterface;
use App\Finance\Application\FinancePaymentService;
use App\Reporting\Domain\EmailMasker;
use App\Reporting\Domain\RevenueAnalyticsCalculator;
use App\Reporting\Domain\RevenueChartViewBuilder;
use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Domain\MoneyCents;
use App\SharedKernel\Domain\Time\AppTimezone;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class FinanceController extends AbstractController
{
    private const int MIN_YEAR = 2000;
    private const int MAX_YEAR = 2100;

    public function __construct(
        private readonly FinancePermitPortInterface $permitPort,
        private readonly FinancePaymentService $paymentService,
        private readonly RevenueAnalyticsCalculator $analyticsCalculator,
        private readonly RevenueChartViewBuilder $chartViewBuilder,
        private readonly FinanceCsvExporterInterface $csvExporter,
        private readonly AuditLoggerInterface $auditLogger,
        private readonly CurrentAuditActorProviderInterface $actorProvider,
        private readonly ClockInterface $clock,
        #[Autowire(param: 'app.timezone')]
        private readonly string $appTimezone = 'Europe/Berlin',
    ) {
    }

    #[Route('/finance', name: 'app_finance_index', methods: ['GET'])]
    #[IsGranted('finance.view')]
    public function index(Request $request): Response
    {
        $nowBerlin = $this->clock->now()->setTimezone(AppTimezone::default());
        $currentYear = (int) $nowBerlin->format('Y');
        $currentMonth = (int) $nowBerlin->format('n');

        $selectedYear = $this->resolveYear($request->query->get('year'), $currentYear);
        $rawStatus = $request->query->getString('status', FinanceListFilterDto::STATUS_UNPAID);
        $requestedPage = max(1, $request->query->getInt('page', 1));

        $filter = new FinanceListFilterDto(
            year: $selectedYear,
            status: $rawStatus,
            page: $requestedPage,
        );

        $canViewFinanceAmounts = $this->isGranted('privacy.finance.view');
        $canViewEmails = $this->isGranted('privacy.emails.view');
        $canMarkPaid = $this->isGranted('finance.mark_paid');
        $canExport = $this->isGranted('finance.export') && $canViewFinanceAmounts;
        $canViewCharts = ($this->isGranted('stats.charts') || $this->isGranted('stats.view')) && $canViewFinanceAmounts;

        $openSummary = $this->permitPort->findOpenReceivablesSummary();
        $revenueRows = $this->permitPort->findRevenueRowsForYears(null);
        $analyticsReport = $this->analyticsCalculator->calculate($revenueRows, $selectedYear, $currentYear);
        $listPage = $this->permitPort->findListPage($filter);
        if ($selectedYear === $currentYear) {
            $currentBucket = $analyticsReport->monthBucket($currentMonth);
            $currentMonthRevenueCents = $currentBucket?->revenue->cents() ?? 0;
        } else {
            $currentYearReport = $this->analyticsCalculator->calculate($revenueRows, $currentYear, $currentYear);
            $currentBucket = $currentYearReport->monthBucket($currentMonth);
            $currentMonthRevenueCents = $currentBucket?->revenue->cents() ?? 0;
        }

        $monthlyChart = $canViewCharts ? $this->chartViewBuilder->buildMonthlyChart($analyticsReport) : null;
        $yearlyChart = $canViewCharts ? $this->chartViewBuilder->buildYearlyChart($analyticsReport) : null;

        $displayRows = [];
        foreach ($listPage->items as $record) {
            $emailDisplay = $record->isAnonymized
                ? 'Anonymisiert'
                : ($canViewEmails ? ($record->applicantEmail ?? '-') : EmailMasker::mask($record->applicantEmail));

            $displayRows[] = [
                'record' => $record,
                'emailDisplay' => $emailDisplay,
                'amountDisplay' => $canViewFinanceAmounts
                    ? MoneyCents::fromCents($record->priceCents)->toEuroFormatted()
                    : '***',
                'discountDisplay' => $canViewFinanceAmounts && $record->discountCents > 0
                    ? MoneyCents::fromCents($record->discountCents)->toEuroFormatted()
                    : null,
                'canOfferMarkPaid' => $canMarkPaid
                    && !$record->isAnonymized
                    && $record->lifecycleState !== 'cancelled'
                    && $record->paymentStatus === 'unpaid',
                'canOfferRemind' => $canMarkPaid
                    && !$record->isAnonymized
                    && $record->lifecycleState !== 'cancelled'
                    && $record->paymentStatus === 'unpaid'
                    && $record->applicantEmail !== null
                    && trim($record->applicantEmail) !== '',
            ];
        }

        $overdueTotalCount = $openSummary['overdueLevel1Count'] + $openSummary['overdueLevel2Count'];
        $overdueTotalCents = $openSummary['overdueLevel1Cents'] + $openSummary['overdueLevel2Cents'];

        return $this->render('finance/index.html.twig', [
            'filter' => $filter,
            'selected_year' => $selectedYear,
            'current_year' => $currentYear,
            'today_berlin_ymd' => $nowBerlin->format('Y-m-d'),
            'analytics' => $analyticsReport,
            'monthly_chart' => $monthlyChart,
            'yearly_chart' => $yearlyChart,
            'open_summary' => $openSummary,
            'overdue_total_count' => $overdueTotalCount,
            'year_revenue_display' => $canViewFinanceAmounts
                ? $analyticsReport->selectedYearSummary->revenue->toEuroFormatted()
                : '***',
            'current_month_revenue_display' => $canViewFinanceAmounts
                ? MoneyCents::fromCents($currentMonthRevenueCents)->toEuroFormatted()
                : '***',
            'unpaid_total_display' => $canViewFinanceAmounts
                ? MoneyCents::fromCents($openSummary['unpaidCents'])->toEuroFormatted()
                : '***',
            'overdue_total_display' => $canViewFinanceAmounts
                ? MoneyCents::fromCents($overdueTotalCents)->toEuroFormatted()
                : '***',
            'list_page' => $listPage,
            'display_rows' => $displayRows,
            'can_view_finance_amounts' => $canViewFinanceAmounts,
            'can_view_emails' => $canViewEmails,
            'can_mark_paid' => $canMarkPaid,
            'can_export' => $canExport,
            'can_view_charts' => $canViewCharts,
            'can_view_permits' => $this->isGranted('permits.view'),
            'app_timezone' => $this->appTimezone,
        ]);
    }

    #[Route('/finance/permits/{id}/mark-paid', name: 'app_finance_mark_paid', methods: ['POST'])]
    #[IsGranted('finance.mark_paid')]
    public function markPaid(string $id, Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('finance_mark_paid_'.$id, $request->request->getString('_token'))) {
            $this->addFlash('error', 'Ungueltiges Sicherheitstoken. Bitte Aktion erneut ausfuehren.');

            return $this->redirectToFinance($request);
        }

        $paidDate = $request->request->getString('paid_date');
        $sendEmail = $request->request->getBoolean('send_email', false);

        try {
            $updated = $this->paymentService->markPaid(
                permitId: $id,
                berlinDateYmd: $paidDate !== '' ? $paidDate : null,
                sendConfirmationEmail: $sendEmail,
                actor: $this->actorProvider->currentActor(),
                ipAddress: $request->getClientIp(),
            );
            $this->addFlash('success', sprintf('Genehmigung %s wurde als bezahlt verbucht.', $updated->code));
        } catch (FinanceOperationException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToFinance($request);
    }

    #[Route('/finance/permits/{id}/remind', name: 'app_finance_remind', methods: ['POST'])]
    #[IsGranted('finance.mark_paid')]
    public function remind(string $id, Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('finance_remind_'.$id, $request->request->getString('_token'))) {
            $this->addFlash('error', 'Ungueltiges Sicherheitstoken. Bitte Aktion erneut ausfuehren.');

            return $this->redirectToFinance($request);
        }

        $forceManual = $request->request->getBoolean('force_manual', false);

        try {
            $updated = $this->paymentService->sendSingleReminder(
                permitId: $id,
                forceManual: $forceManual,
                actor: $this->actorProvider->currentActor(),
                ipAddress: $request->getClientIp(),
            );
            $this->addFlash('success', sprintf('Zahlungserinnerung fuer Genehmigung %s wurde versendet.', $updated->code));
        } catch (FinanceOperationException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToFinance($request);
    }

    #[Route('/finance/reminders/send-due', name: 'app_finance_reminders_send_due', methods: ['POST'])]
    #[IsGranted('finance.mark_paid')]
    public function sendDueReminders(Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('finance_reminders_send_due', $request->request->getString('_token'))) {
            $this->addFlash('error', 'Ungueltiges Sicherheitstoken. Bitte Aktion erneut ausfuehren.');

            return $this->redirectToFinance($request);
        }

        $result = $this->paymentService->sendBatchDueReminders(
            actor: $this->actorProvider->currentActor(),
            ipAddress: $request->getClientIp(),
        );

        if ($result->sentCount === 0) {
            $this->addFlash('info', 'Aktuell sind keine faelligen Genehmigungen ausserhalb der 7-Tage-Sperrfrist vorhanden.');
        } else {
            $this->addFlash(
                'success',
                sprintf(
                    'Zahlungserinnerungen versendet: %d (uebersprungen: %d).',
                    $result->sentCount,
                    $result->skippedCount,
                ),
            );
        }

        return $this->redirectToFinance($request);
    }

    #[Route('/finance/export/csv', name: 'app_finance_export_csv', methods: ['POST'])]
    #[IsGranted('finance.export')]
    public function exportCsv(Request $request): Response
    {
        $this->denyAccessUnlessGranted('privacy.finance.view');

        if (!$this->isCsrfTokenValid('finance_export_csv', $request->request->getString('_token'))) {
            $this->addFlash('error', 'Ungueltiges Sicherheitstoken fuer den CSV-Export.');

            return $this->redirectToFinance($request);
        }

        $currentYear = (int) $this->clock->now()->setTimezone(AppTimezone::default())->format('Y');
        $year = $this->resolveYear($request->request->get('year'), $currentYear);
        $rawScope = strtolower(trim($request->request->getString('scope', FinanceCsvExporterInterface::SCOPE_PAID)));
        $scope = in_array($rawScope, FinanceCsvExporterInterface::ALLOWED_SCOPES, true)
            ? $rawScope
            : FinanceCsvExporterInterface::SCOPE_PAID;

        $canViewEmails = $this->isGranted('privacy.emails.view');
        $records = $this->permitPort->findForCsvExport($year, $scope);
        $csvContent = $this->csvExporter->export($records, $year, $scope, $canViewEmails);
        $filename = $this->csvExporter->buildFilename($year, $scope);

        $this->auditLogger->log(new AuditEntry(
            action: 'finance.csv_exported',
            actor: $this->actorProvider->currentActor(),
            targetType: 'finance',
            targetId: null,
            context: [
                'year' => $year,
                'scope' => $scope,
                'row_count' => count($records),
                'emails_masked' => !$canViewEmails,
            ],
            ipAddress: $request->getClientIp(),
        ));

        return new Response($csvContent, Response::HTTP_OK, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function resolveYear(mixed $rawYear, int $fallbackYear): int
    {
        if (is_int($rawYear)) {
            $candidate = $rawYear;
        } elseif (is_string($rawYear) && preg_match('/^\d{4}$/', trim($rawYear)) === 1) {
            $candidate = (int) trim($rawYear);
        } else {
            return $fallbackYear;
        }

        return ($candidate >= self::MIN_YEAR && $candidate <= self::MAX_YEAR) ? $candidate : $fallbackYear;
    }

    private function redirectToFinance(Request $request): RedirectResponse
    {
        $currentYear = (int) $this->clock->now()->setTimezone(AppTimezone::default())->format('Y');
        $year = $this->resolveYear($request->request->get('return_year'), $currentYear);
        $rawStatus = strtolower(trim($request->request->getString('return_status', FinanceListFilterDto::STATUS_UNPAID)));
        $status = in_array($rawStatus, FinanceListFilterDto::ALLOWED_STATUSES, true)
            ? $rawStatus
            : FinanceListFilterDto::STATUS_UNPAID;
        $page = max(1, $request->request->getInt('return_page', 1));

        return $this->redirectToRoute('app_finance_index', [
            'year' => $year,
            'status' => $status,
            'page' => $page,
        ], Response::HTTP_SEE_OTHER);
    }
}
