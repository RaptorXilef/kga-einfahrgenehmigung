<?php

declare(strict_types=1);

namespace App\Finance\Infrastructure\Http\Controller;

use App\Contracts\Audit\AuditActor;
use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Finance\Application\FinancePaymentService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

final class PaymentRemindersCronController extends AbstractController
{
    private const int MIN_CRON_TOKEN_LENGTH = 16;

    public function __construct(
        private readonly FinancePaymentService $paymentService,
        private readonly AuditLoggerInterface $auditLogger,
        #[Autowire(service: 'limiter.cron_payment_reminders')]
        private readonly RateLimiterFactoryInterface $cronLimiter,
        #[Autowire(param: 'app.cron_token')]
        private readonly string $configuredCronToken,
    ) {
    }

    #[Route('/api/cron/payment-reminders', name: 'app_api_cron_payment_reminders', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $limiter = $this->cronLimiter->create('cron_payment_reminders:'.hash('sha256', $request->getClientIp() ?? 'unknown'));
        if (!$limiter->consume(1)->isAccepted()) {
            return new JsonResponse(['error' => 'rate_limited'], Response::HTTP_TOO_MANY_REQUESTS);
        }

        // Fail-closed: reject whenever APP_CRON_TOKEN is empty or shorter than 16 chars.
        $expectedToken = trim($this->configuredCronToken);
        if ($expectedToken === '' || strlen($expectedToken) < self::MIN_CRON_TOKEN_LENGTH) {
            return new JsonResponse(['error' => 'cron_not_configured'], Response::HTTP_FORBIDDEN);
        }

        // Never accept secret tokens via URL query parameters!
        if ($request->query->count() > 0) {
            $this->auditUnauthorizedCronAttempt('query_params_forbidden');

            return new JsonResponse(['error' => 'forbidden'], Response::HTTP_FORBIDDEN);
        }

        $providedToken = trim((string) $request->headers->get('X-Cron-Token', ''));
        if ($providedToken === '' || !hash_equals($expectedToken, $providedToken)) {
            $this->auditUnauthorizedCronAttempt('invalid_header_token');

            return new JsonResponse(['error' => 'forbidden'], Response::HTTP_FORBIDDEN);
        }

        $result = $this->paymentService->sendBatchDueReminders(
            AuditActor::systemCron('http_cron'),
            $request->getClientIp(),
        );

        return new JsonResponse([
            'status' => 'ok',
            'sentCount' => $result->sentCount,
            'skippedCount' => $result->skippedCount,
        ], Response::HTTP_OK);
    }

    private function auditUnauthorizedCronAttempt(string $reason): void
    {
        $this->auditLogger->log(new AuditEntry(
            action: 'system.cron.unauthorized',
            actor: AuditActor::anonymous(),
            targetType: 'cron_endpoint',
            targetId: 'payment_reminders',
            context: [
                'endpoint' => 'payment_reminders',
                'reason_code' => $reason,
            ],
        ));
    }
}
