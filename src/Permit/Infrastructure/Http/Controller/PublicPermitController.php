<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Http\Controller;

use App\Contracts\Audit\AuditActor;
use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Contracts\Crypto\BlindIndexInterface;
use App\Contracts\Voucher\VoucherCheckoutPortInterface;
use App\Contracts\Voucher\VoucherQuoteRequest;
use App\Permit\Application\OpeningHoursDisplayFormatter;
use App\Permit\Application\PublicPermitVerificationService;
use App\Permit\Domain\BotProtectionPolicy;
use App\Permit\Domain\ContentSpamFilter;
use App\Permit\Domain\EmailDomainPolicy;
use App\Permit\Domain\OpeningHoursAndHolidayResolver;
use App\Permit\Domain\PermitBlindIndexContext;
use App\Permit\Domain\PermitDomainException;
use App\Permit\Domain\PermitFinancialCalculator;
use App\Permit\Domain\PermitTemplateCatalog;
use App\Permit\Domain\ProofOfWorkChallenge;
use App\Permit\Domain\VehicleType;
use App\Permit\Infrastructure\AntiSpam\DnsMxCheckerInterface;
use App\Permit\Infrastructure\Persistence\Repository\DisposableEmailDomainRepository;
use App\Permit\Infrastructure\Persistence\Repository\PermitRepository;
use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Domain\EmailAddress;
use App\SharedKernel\Domain\LicensePlate;
use App\SharedKernel\Domain\MoneyCents;
use App\SharedKernel\Domain\PlotNumber;
use App\SharedKernel\Domain\Time\AppTimezone;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

final class PublicPermitController extends AbstractController
{
    /** @var array<string, string> */
    private const array PURPOSES = [
        'bau' => 'Baumassnahmen (genehmigt)',
        'abriss' => 'Abriss',
        'liefer' => 'Lieferung',
        'entsorg' => 'Entsorgung / Abfuhr',
        'privat' => 'Privat / Sonstiges',
    ];

    public function __construct(
        private readonly PermitTemplateCatalog $templateCatalog,
        private readonly PermitFinancialCalculator $financialCalculator,
        private readonly OpeningHoursAndHolidayResolver $openingHoursResolver,
        private readonly OpeningHoursDisplayFormatter $openingHoursFormatter,
        private readonly BotProtectionPolicy $botProtectionPolicy,
        private readonly ProofOfWorkChallenge $proofOfWorkChallenge,
        private readonly ContentSpamFilter $contentSpamFilter,
        private readonly EmailDomainPolicy $emailDomainPolicy,
        private readonly DisposableEmailDomainRepository $disposableDomainRepository,
        private readonly DnsMxCheckerInterface $dnsMxChecker,
        private readonly PermitRepository $permitRepository,
        private readonly BlindIndexInterface $blindIndex,
        private readonly PublicPermitVerificationService $verificationService,
        private readonly VoucherCheckoutPortInterface $voucherCheckout,
        private readonly AuditLoggerInterface $auditLogger,
        private readonly ClockInterface $clock,
        #[Autowire(service: 'limiter.permit_submit')]
        private readonly RateLimiterFactoryInterface $permitSubmitLimiter,
        #[Autowire(service: 'limiter.permit_api')]
        private readonly RateLimiterFactoryInterface $permitApiLimiter,
        #[Autowire(service: 'cache.app')]
        private readonly CacheItemPoolInterface $cachePool,
        #[Autowire(param: 'app.antibot_pow_enabled')]
        private readonly bool $powEnabled,
        #[Autowire(param: 'app.antibot_pow_difficulty')]
        private readonly int $powDifficulty,
        #[Autowire(param: 'app.max_plot_number')]
        private readonly int $maxPlotNumber,
        #[Autowire(param: 'app.association_name')]
        private readonly string $associationName,
    ) {
    }

    #[Route('/', name: 'app_permit_apply', methods: ['GET', 'POST'])]
    public function apply(Request $request): Response
    {
        return $this->handleApplicationForm($request, false);
    }

    #[Route('/embed', name: 'app_permit_embed', methods: ['GET', 'POST'])]
    public function embed(Request $request): Response
    {
        return $this->handleApplicationForm($request, true);
    }

    #[Route('/api/permit/price-preview', name: 'app_api_permit_price_preview', methods: ['POST'])]
    public function pricePreview(Request $request): JsonResponse
    {
        $limiter = $this->permitApiLimiter->create($this->ipRateLimitKey($request, 'price_preview'));
        if (!$limiter->consume(1)->isAccepted()) {
            return new JsonResponse(['error' => 'Zu viele Anfragen. Bitte warten Sie einen Moment.'], Response::HTTP_TOO_MANY_REQUESTS);
        }

        $payload = $this->extractPostPayload($request);
        $csrfToken = $this->extractApiCsrfToken($request, $payload);
        if (!$this->isCsrfTokenValid('permit_api', $csrfToken)) {
            return new JsonResponse(['error' => 'Ungueltiges Sicherheitstoken. Bitte Seite neu laden.'], Response::HTTP_FORBIDDEN);
        }

        $publicTemplates = $this->templateCatalog->publicTemplates();
        $defaultTemplateKey = $publicTemplates[0]->key ?? 'std_7';
        $templateKey = is_string($payload['template_key'] ?? null) ? trim($payload['template_key']) : $defaultTemplateKey;
        if (!$this->templateCatalog->has($templateKey) || !$this->templateCatalog->get($templateKey)->isPublic) {
            return new JsonResponse(['error' => 'Unbekannte oeffentliche Vorlage.'], Response::HTTP_BAD_REQUEST);
        }

        $vehicleType = VehicleType::tryFrom(is_string($payload['vehicle_type'] ?? null) ? trim($payload['vehicle_type']) : VehicleType::PKW->value);
        if ($vehicleType === null) {
            return new JsonResponse(['error' => 'Ungueltiger Fahrzeugtyp.'], Response::HTTP_BAD_REQUEST);
        }

        $template = $this->templateCatalog->get($templateKey);
        $berlinTz = AppTimezone::default();
        $today = $this->clock->today();
        $rawValidFrom = is_string($payload['valid_from'] ?? null) ? trim($payload['valid_from']) : $today->format('Y-m-d');
        $validFrom = $this->parseDate($rawValidFrom, $berlinTz) ?? $today;

        $rawValidUntil = is_string($payload['valid_until'] ?? null) ? trim($payload['valid_until']) : '';
        $customUntil = $rawValidUntil !== '' ? $this->parseDate($rawValidUntil, $berlinTz) : null;

        try {
            $validUntil = $template->computeEndDate($validFrom, $customUntil);
        } catch (PermitDomainException $e) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        $basePrice = $this->financialCalculator->basePrice($template, $vehicleType);
        $rawVoucherCode = is_string($payload['voucher_code'] ?? null) ? trim($payload['voucher_code']) : '';

        $discountCents = 0;
        $finalPrice = $basePrice;
        $voucherCode = null;
        $voucherValid = null;
        $voucherLabel = null;
        $voucherMessage = null;

        if ($rawVoucherCode !== '') {
            $quote = $this->voucherCheckout->previewQuote(new VoucherQuoteRequest(
                code: $rawVoucherCode,
                templateKey: $template->key,
                basePriceCents: $basePrice->cents(),
                referenceDate: $this->clock->now(),
            ));
            $voucherValid = $quote->isValid;
            $voucherCode = $quote->normalizedCode;
            $discountCents = $quote->discountCents;
            $finalPrice = MoneyCents::fromCents($quote->finalPriceCents);
            $voucherLabel = $quote->discountLabel;
            $voucherMessage = $quote->isValid ? $quote->discountLabel : $quote->errorMessage;
        }

        $discountFormatted = MoneyCents::fromCents($discountCents)->toEuroFormatted();
        $blocks = $this->openingHoursResolver->openingHoursForDateRange($validFrom, $validUntil);
        $holidays = $this->openingHoursResolver->holidaysInRange($validFrom, $validUntil);

        return new JsonResponse([
            'templateKey' => $template->key,
            'templateLabel' => $template->label,
            'isCustomDuration' => $template->isCustomDuration(),
            'vehicleType' => $vehicleType->value,
            'vehicleTypeLabel' => $vehicleType->label(),
            'showsCompany' => $vehicleType->showsCompany(),
            'requiresLicensePlate' => $vehicleType->requiresLicensePlate(),
            'basePriceCents' => $basePrice->cents(),
            'basePriceFormatted' => $basePrice->toEuroFormatted(),
            'discountCents' => $discountCents,
            'discountFormatted' => $discountFormatted,
            'finalPriceCents' => $finalPrice->cents(),
            'finalPriceFormatted' => $finalPrice->toEuroFormatted(),
            'priceCents' => $finalPrice->cents(),
            'priceFormatted' => $finalPrice->toEuroFormatted(),
            'voucherCode' => $voucherCode,
            'voucherValid' => $voucherValid,
            'voucherLabel' => $voucherLabel,
            'voucherMessage' => $voucherMessage,
            'validFrom' => $validFrom->format('Y-m-d'),
            'validUntil' => $validUntil->format('Y-m-d'),
            'validFromFormatted' => $validFrom->format('d.m.Y'),
            'validUntilFormatted' => $validUntil->format('d.m.Y'),
            'openingHoursSummary' => $this->openingHoursFormatter->formatBlocks($blocks),
            'holidays' => $this->openingHoursFormatter->formatHolidays($holidays),
        ]);
    }

    #[Route('/api/permit/date-info', name: 'app_api_permit_date_info', methods: ['POST'])]
    public function dateInfo(Request $request): JsonResponse
    {
        $limiter = $this->permitApiLimiter->create($this->ipRateLimitKey($request, 'date_info'));
        if (!$limiter->consume(1)->isAccepted()) {
            return new JsonResponse(['error' => 'Zu viele Anfragen. Bitte warten Sie einen Moment.'], Response::HTTP_TOO_MANY_REQUESTS);
        }

        $payload = $this->extractPostPayload($request);
        $csrfToken = $this->extractApiCsrfToken($request, $payload);
        if (!$this->isCsrfTokenValid('permit_api', $csrfToken)) {
            return new JsonResponse(['error' => 'Ungueltiges Sicherheitstoken. Bitte Seite neu laden.'], Response::HTTP_FORBIDDEN);
        }

        $berlinTz = AppTimezone::default();
        $rawFrom = is_string($payload['valid_from'] ?? null) ? trim($payload['valid_from']) : '';
        $validFrom = $this->parseDate($rawFrom, $berlinTz);
        if ($validFrom === null) {
            return new JsonResponse(['error' => 'Bitte geben Sie ein gueltiges Startdatum im Format JJJJ-MM-TT an.'], Response::HTTP_BAD_REQUEST);
        }

        $rawUntil = is_string($payload['valid_until'] ?? null) ? trim($payload['valid_until']) : '';
        $validUntil = $rawUntil !== '' ? $this->parseDate($rawUntil, $berlinTz) : null;

        if ($validUntil === null) {
            $templateKey = is_string($payload['template_key'] ?? null) ? trim($payload['template_key']) : 'std_7';
            if ($this->templateCatalog->has($templateKey) && !$this->templateCatalog->get($templateKey)->isCustomDuration()) {
                $validUntil = $this->templateCatalog->computeEndDate($templateKey, $validFrom);
            } else {
                $validUntil = $validFrom;
            }
        }

        if ($validUntil < $validFrom) {
            return new JsonResponse(['error' => 'Das Enddatum darf nicht vor dem Startdatum liegen.'], Response::HTTP_BAD_REQUEST);
        }

        $blocks = $this->openingHoursResolver->openingHoursForDateRange($validFrom, $validUntil);
        $holidays = $this->openingHoursResolver->holidaysInRange($validFrom, $validUntil);

        return new JsonResponse([
            'validFrom' => $validFrom->format('Y-m-d'),
            'validUntil' => $validUntil->format('Y-m-d'),
            'validFromFormatted' => $validFrom->format('d.m.Y'),
            'validUntilFormatted' => $validUntil->format('d.m.Y'),
            'isStartRestrictedDay' => $this->openingHoursResolver->isRestrictedDay($validFrom),
            'startHolidayName' => $this->openingHoursResolver->holidayName($validFrom),
            'openingHoursSummary' => $this->openingHoursFormatter->formatBlocks($blocks),
            'holidays' => $this->openingHoursFormatter->formatHolidays($holidays),
        ]);
    }

    private function handleApplicationForm(Request $request, bool $isEmbed): Response
    {
        $publicTemplates = $this->templateCatalog->publicTemplates();
        $defaultTemplate = $publicTemplates[0] ?? $this->templateCatalog->get('std_7');
        $today = $this->clock->today();

        $formData = [
            'template_key' => $defaultTemplate->key,
            'vehicle_type' => VehicleType::PKW->value,
            'purpose' => 'privat',
            'valid_from' => $today->format('Y-m-d'),
            'valid_until' => $defaultTemplate->computeEndDate($today)->format('Y-m-d'),
            'first_name' => '',
            'last_name' => '',
            'email' => '',
            'phone' => '',
            'company' => '',
            'license_plate' => '',
            'plot_number' => '',
            'voucher_code' => '',
            'agree_agb' => false,
            'agree_privacy' => false,
            'agree_order' => false,
        ];

        $errors = [];
        $statusCode = Response::HTTP_OK;

        if ($request->isMethod('POST')) {
            $post = $request->request;
            $formData = [
                'template_key' => trim($post->getString('template_key', $defaultTemplate->key)),
                'vehicle_type' => trim($post->getString('vehicle_type', VehicleType::PKW->value)),
                'purpose' => trim($post->getString('purpose', 'privat')),
                'valid_from' => trim($post->getString('valid_from', $today->format('Y-m-d'))),
                'valid_until' => trim($post->getString('valid_until', '')),
                'first_name' => trim($post->getString('first_name', '')),
                'last_name' => trim($post->getString('last_name', '')),
                'email' => trim($post->getString('email', '')),
                'phone' => trim($post->getString('phone', '')),
                'company' => trim($post->getString('company', '')),
                'license_plate' => trim($post->getString('license_plate', '')),
                'plot_number' => trim($post->getString('plot_number', '')),
                'voucher_code' => trim($post->getString('voucher_code', '')),
                'agree_agb' => $post->getBoolean('agree_agb'),
                'agree_privacy' => $post->getBoolean('agree_privacy'),
                'agree_order' => $post->getBoolean('agree_order'),
            ];

            $csrfToken = $post->getString('_token');
            if (!$this->isCsrfTokenValid('permit_apply', $csrfToken)) {
                $errors[] = 'Das Sicherheits-Token ist abgelaufen. Bitte laden Sie das Formular neu und senden Sie es erneut ab.';
                $statusCode = Response::HTTP_FORBIDDEN;
            } else {
                $result = $this->processSubmission($request, $formData);
                if ($result['redirect'] === true) {
                    $request->getSession()->set('kga_verify_pending', true);

                    return $this->redirectToRoute('app_permit_verify', [], Response::HTTP_SEE_OTHER);
                }

                $errors = $result['errors'];
                $statusCode = $result['statusCode'];
            }
        }

        $selectedTemplate = $this->templateCatalog->has($formData['template_key']) && $this->templateCatalog->get($formData['template_key'])->isPublic
            ? $this->templateCatalog->get($formData['template_key'])
            : $defaultTemplate;
        $selectedVehicle = VehicleType::tryFrom($formData['vehicle_type']) ?? VehicleType::PKW;

        $berlinTz = AppTimezone::default();
        $previewStart = $this->parseDate($formData['valid_from'], $berlinTz) ?? $today;
        $previewCustomUntil = $formData['valid_until'] !== '' ? $this->parseDate($formData['valid_until'], $berlinTz) : null;
        try {
            $previewEnd = $selectedTemplate->computeEndDate($previewStart, $previewCustomUntil);
        } catch (PermitDomainException) {
            $previewEnd = $previewStart;
        }

        $previewBasePrice = $this->financialCalculator->basePrice($selectedTemplate, $selectedVehicle);
        $previewFinalPrice = $previewBasePrice;
        $previewDiscountCents = 0;
        $previewVoucherLabel = null;
        $previewVoucherValid = null;
        $previewVoucherMessage = null;

        if ($formData['voucher_code'] !== '') {
            $previewQuote = $this->voucherCheckout->previewQuote(new VoucherQuoteRequest(
                code: $formData['voucher_code'],
                templateKey: $selectedTemplate->key,
                basePriceCents: $previewBasePrice->cents(),
                referenceDate: $this->clock->now(),
            ));
            $previewVoucherValid = $previewQuote->isValid;
            $previewDiscountCents = $previewQuote->discountCents;
            $previewFinalPrice = MoneyCents::fromCents($previewQuote->finalPriceCents);
            $previewVoucherLabel = $previewQuote->discountLabel;
            $previewVoucherMessage = $previewQuote->isValid ? $previewQuote->discountLabel : $previewQuote->errorMessage;
        }

        $previewBlocks = $this->openingHoursResolver->openingHoursForDateRange($previewStart, $previewEnd);
        $previewHolidays = $this->openingHoursResolver->holidaysInRange($previewStart, $previewEnd);

        $powChallenge = $this->powEnabled
            ? $this->proofOfWorkChallenge->issue($this->powDifficulty)
            : null;

        $response = $this->render('permit/apply.html.twig', [
            'is_embed' => $isEmbed,
            'association_name' => $this->associationName,
            'form_action' => $isEmbed ? $this->generateUrl('app_permit_embed') : $this->generateUrl('app_permit_apply'),
            'templates' => $publicTemplates,
            'vehicle_types' => VehicleType::cases(),
            'purposes' => self::PURPOSES,
            'form_data' => $formData,
            'errors' => $errors,
            'today_iso' => $today->format('Y-m-d'),
            'max_plot_number' => $this->maxPlotNumber,
            'bot_token' => $this->botProtectionPolicy->issueFormToken(),
            'pow_enabled' => $this->powEnabled,
            'pow_challenge' => $powChallenge,
            'preview' => [
                'template_label' => $selectedTemplate->label,
                'vehicle_label' => $selectedVehicle->label(),
                'base_price_formatted' => $previewBasePrice->toEuroFormatted(),
                'discount_cents' => $previewDiscountCents,
                'discount_formatted' => MoneyCents::fromCents($previewDiscountCents)->toEuroFormatted(),
                'price_formatted' => $previewFinalPrice->toEuroFormatted(),
                'voucher_label' => $previewVoucherLabel,
                'voucher_valid' => $previewVoucherValid,
                'voucher_message' => $previewVoucherMessage,
                'valid_from_formatted' => $previewStart->format('d.m.Y'),
                'valid_until_formatted' => $previewEnd->format('d.m.Y'),
                'opening_hours' => $this->openingHoursFormatter->formatBlocks($previewBlocks),
                'holidays' => $this->openingHoursFormatter->formatHolidays($previewHolidays),
                'shows_company' => $selectedVehicle->showsCompany(),
                'requires_license_plate' => $selectedVehicle->requiresLicensePlate(),
                'is_custom_duration' => $selectedTemplate->isCustomDuration(),
            ],
        ]);
        $response->setStatusCode($statusCode);

        return $response;
    }

    /**
     * @param array<string, mixed> $formData
     *
     * @return array{redirect: bool, errors: list<string>, statusCode: int}
     */
    private function processSubmission(Request $request, array $formData): array
    {
        $templateKey = is_string($formData['template_key'] ?? null) ? $formData['template_key'] : 'std_7';

        // Layer 1a: Rate Limiting (IP-based, non-PII hashed key)
        $limiter = $this->permitSubmitLimiter->create($this->ipRateLimitKey($request, 'submit'));
        if (!$limiter->consume(1)->isAccepted()) {
            $this->auditBlocked('permit.submit.blocked_rate_limit', 'antibot', 'rate_limit', $templateKey);

            return [
                'redirect' => false,
                'errors' => ['Zu viele Antraege in kurzer Zeit. Bitte versuchen Sie es in einigen Minuten erneut.'],
                'statusCode' => Response::HTTP_TOO_MANY_REQUESTS,
            ];
        }

        // Layer 1b: Honeypot
        $honeypot = $request->request->getString('hp_contact_website');
        if ($this->botProtectionPolicy->isHoneypotTriggered($honeypot)) {
            $this->auditBlocked('permit.submit.blocked_bot', 'antibot', 'honeypot', $templateKey);

            return [
                'redirect' => false,
                'errors' => ['Die Anfrage konnte nicht verarbeitet werden. Bitte pruefen Sie Ihre Eingaben und versuchen Sie es erneut.'],
                'statusCode' => Response::HTTP_UNPROCESSABLE_ENTITY,
            ];
        }

        // Layer 1c: Signed Min-Submit-Time Token
        $botToken = $request->request->getString('_bot_token');
        $botTokenFailure = $this->botProtectionPolicy->verifyFormToken($botToken);
        if ($botTokenFailure !== null) {
            $this->auditBlocked('permit.submit.blocked_bot', 'antibot', $botTokenFailure, $templateKey);

            return [
                'redirect' => false,
                'errors' => ['Das Formular wurde zu schnell oder mit abgelaufenem Schutz-Token abgesendet. Bitte warten Sie einen Moment und senden Sie es erneut ab.'],
                'statusCode' => Response::HTTP_UNPROCESSABLE_ENTITY,
            ];
        }

        // Layer 1d: Optional Self-Hosted Proof-of-Work Challenge (with single-use replay protection)
        if ($this->powEnabled) {
            $powChallenge = $request->request->getString('_pow_challenge');
            $powNonce = $request->request->getString('_pow_nonce');
            $powFailure = $this->proofOfWorkChallenge->verify($powChallenge, $powNonce, $this->powDifficulty);
            if ($powFailure !== null) {
                $this->auditBlocked('permit.submit.blocked_bot', 'antibot', $powFailure, $templateKey);

                return [
                    'redirect' => false,
                    'errors' => ['Die automatische Sicherheitspruefung ist noch nicht abgeschlossen oder abgelaufen. Bitte versuchen Sie es erneut.'],
                    'statusCode' => Response::HTTP_UNPROCESSABLE_ENTITY,
                ];
            }

            $replayKey = $this->proofOfWorkChallenge->replayKey($powChallenge);
            $replayItem = $this->cachePool->getItem($replayKey);
            if ($replayItem->isHit()) {
                $this->auditBlocked('permit.submit.blocked_bot', 'antibot', 'pow_replay', $templateKey);

                return [
                    'redirect' => false,
                    'errors' => ['Die Sicherheitspruefung wurde bereits verwendet. Bitte laden Sie das Formular neu.'],
                    'statusCode' => Response::HTTP_UNPROCESSABLE_ENTITY,
                ];
            }

            $replayItem->set(true);
            $replayItem->expiresAfter(ProofOfWorkChallenge::DEFAULT_TTL_SECONDS + 60);
            $this->cachePool->save($replayItem);
        }

        $errors = [];

        // Layer 3: Strict Template, Vehicle, Content Spam, and VO Validation
        if (!$this->templateCatalog->has($templateKey) || !$this->templateCatalog->get($templateKey)->isPublic) {
            $errors[] = 'Bitte waehlen Sie eine gueltige Genehmigungsvorlage.';
        }

        $vehicleType = VehicleType::tryFrom(is_string($formData['vehicle_type'] ?? null) ? $formData['vehicle_type'] : '');
        if ($vehicleType === null) {
            $errors[] = 'Bitte waehlen Sie einen gueltigen Fahrzeugtyp.';
        }

        $firstName = is_string($formData['first_name'] ?? null) ? $formData['first_name'] : '';
        $lastName = is_string($formData['last_name'] ?? null) ? $formData['last_name'] : '';
        $company = is_string($formData['company'] ?? null) && $formData['company'] !== '' ? $formData['company'] : null;

        if ($firstName === '' || mb_strlen($firstName, 'UTF-8') > 80) {
            $errors[] = 'Bitte geben Sie Ihren Vornamen an (max. 80 Zeichen).';
        }
        if ($lastName === '' || mb_strlen($lastName, 'UTF-8') > 80) {
            $errors[] = 'Bitte geben Sie Ihren Nachnamen an (max. 80 Zeichen).';
        }
        if ($company !== null && mb_strlen($company, 'UTF-8') > 120) {
            $errors[] = 'Der Firmenname darf hoechstens 120 Zeichen enthalten.';
        }

        $spamReason = $this->contentSpamFilter->checkApplicantFields($firstName, $lastName, $company);
        if ($spamReason !== null) {
            $this->auditBlocked('permit.submit.blocked_spam_content', 'content', $spamReason, $templateKey);

            return [
                'redirect' => false,
                'errors' => ['Links, Webadressen oder HTML-Code sind in Namens- und Firmenfeldern nicht erlaubt.'],
                'statusCode' => Response::HTTP_UNPROCESSABLE_ENTITY,
            ];
        }

        $email = null;
        try {
            $email = EmailAddress::fromString(is_string($formData['email'] ?? null) ? $formData['email'] : '');
        } catch (\InvalidArgumentException) {
            $errors[] = 'Bitte geben Sie eine gueltige E-Mail-Adresse an.';
        }

        $plotNumber = null;
        try {
            $plotNumber = PlotNumber::fromString(is_string($formData['plot_number'] ?? null) ? $formData['plot_number'] : '', $this->maxPlotNumber);
        } catch (\InvalidArgumentException) {
            $errors[] = sprintf('Bitte geben Sie eine gueltige Parzellennummer an (z. B. 42, 42a oder 42/2, max. %d).', $this->maxPlotNumber);
        }

        $licensePlate = null;
        $rawPlate = is_string($formData['license_plate'] ?? null) ? $formData['license_plate'] : '';
        if ($rawPlate !== '') {
            try {
                $licensePlate = LicensePlate::fromString($rawPlate);
            } catch (\InvalidArgumentException) {
                $errors[] = 'Bitte geben Sie ein gueltiges Kfz-Kennzeichen an (z. B. B-AB 1234).';
            }
        } elseif ($vehicleType !== null && $vehicleType->requiresLicensePlate()) {
            $errors[] = 'Fuer einen Privat-PKW ist die Angabe des Kfz-Kennzeichens erforderlich.';
        }

        $phone = is_string($formData['phone'] ?? null) && $formData['phone'] !== '' ? $formData['phone'] : null;
        if ($phone !== null && (mb_strlen($phone, 'UTF-8') > 40 || preg_match('/^[0-9+\/\s()-]+$/', $phone) !== 1)) {
            $errors[] = 'Bitte geben Sie eine gueltige Telefonnummer an (oder lassen Sie das Feld leer).';
        }

        $berlinTz = AppTimezone::default();
        $today = $this->clock->today();
        $validFrom = $this->parseDate(is_string($formData['valid_from'] ?? null) ? $formData['valid_from'] : '', $berlinTz);
        $validUntil = null;
        if ($validFrom === null) {
            $errors[] = 'Bitte waehlen Sie ein gueltiges Startdatum.';
        } elseif ($validFrom < $today) {
            $errors[] = 'Das Startdatum darf nicht in der Vergangenheit liegen.';
        } elseif ($this->templateCatalog->has($templateKey) && $this->templateCatalog->get($templateKey)->isPublic) {
            $rawUntil = is_string($formData['valid_until'] ?? null) ? $formData['valid_until'] : '';
            $customUntil = $rawUntil !== '' ? $this->parseDate($rawUntil, $berlinTz) : null;
            try {
                $validUntil = $this->templateCatalog->computeEndDate($templateKey, $validFrom, $customUntil);
            } catch (PermitDomainException) {
                $errors[] = 'Der gewaehlte Zeitraum ist ungueltig.';
            }
        }

        $agreeAgb = (bool) ($formData['agree_agb'] ?? false);
        $agreePrivacy = (bool) ($formData['agree_privacy'] ?? false);
        $agreeOrder = (bool) ($formData['agree_order'] ?? false);
        if (!$agreeAgb || !$agreePrivacy || !$agreeOrder) {
            $errors[] = 'Bitte bestaetigen Sie alle erforderlichen Hinweise (AGB, Datenschutz und Gartenordnung).';
        }

        if ($errors !== []) {
            return [
                'redirect' => false,
                'errors' => $errors,
                'statusCode' => Response::HTTP_UNPROCESSABLE_ENTITY,
            ];
        }

        assert($email instanceof EmailAddress);
        assert($plotNumber instanceof PlotNumber);
        assert($vehicleType instanceof VehicleType);
        assert($validFrom instanceof \DateTimeImmutable);
        assert($validUntil instanceof \DateTimeImmutable);

        // Layer 2a: Disposable Email Domain Policy (with admin allow override + subdomain match)
        $domain = $email->domain();
        $candidates = $this->emailDomainPolicy->candidateDomains($domain);
        $dbEntries = $this->disposableDomainRepository->findByDomains($candidates);

        $allowedDomains = [];
        $blockedDomains = [];
        foreach ($dbEntries as $entry) {
            if ($entry->isAllowList()) {
                $allowedDomains[] = $entry->getDomain();
            } else {
                $blockedDomains[] = $entry->getDomain();
            }
        }

        if ($this->emailDomainPolicy->isBlocked($domain, $allowedDomains, $blockedDomains)) {
            $this->auditBlocked('permit.submit.blocked_fakemail', 'fakemail', 'disposable_domain', $templateKey, $domain);

            return [
                'redirect' => false,
                'errors' => ['Wegwerf-E-Mail-Adressen koennen fuer Einfahrgenehmigungen nicht verwendet werden. Bitte nutzen Sie eine regulaere E-Mail-Adresse.'],
                'statusCode' => Response::HTTP_UNPROCESSABLE_ENTITY,
            ];
        }

        // Layer 2b: DNS MX / Null-MX Check
        if (!$this->dnsMxChecker->hasValidMailHost($domain)) {
            $this->auditBlocked('permit.submit.blocked_fakemail', 'fakemail', 'dns_mx_invalid', $templateKey, $domain);

            return [
                'redirect' => false,
                'errors' => ['Fuer die angegebene E-Mail-Domain konnte kein gueltiger Mailserver ermittelt werden. Bitte pruefen Sie die Schreibweise.'],
                'statusCode' => Response::HTTP_UNPROCESSABLE_ENTITY,
            ];
        }

        // Overlapping active plate collision check (rotation-safe via computeAllForLookup)
        if ($licensePlate !== null) {
            $plateBlindIndexes = $this->blindIndex->computeAllForLookup(
                PermitBlindIndexContext::LICENSE_PLATE,
                $licensePlate->toNormalized(),
            );
            if ($this->permitRepository->existsOverlappingActivePermitForPlate($plateBlindIndexes, $validFrom, $validUntil)) {
                return [
                    'redirect' => false,
                    'errors' => ['Fuer dieses Kfz-Kennzeichen liegt im gewaehlten Zeitraum bereits eine aktive Einfahrgenehmigung vor.'],
                    'statusCode' => Response::HTTP_CONFLICT,
                ];
            }
        }

        $rawVoucherCode = is_string($formData['voucher_code'] ?? null) ? trim($formData['voucher_code']) : '';
        $validatedVoucherCode = null;
        if ($rawVoucherCode !== '') {
            $voucherTemplate = $this->templateCatalog->get($templateKey);
            $basePrice = $this->financialCalculator->basePrice($voucherTemplate, $vehicleType);
            $voucherQuote = $this->voucherCheckout->previewQuote(new VoucherQuoteRequest(
                code: $rawVoucherCode,
                templateKey: $voucherTemplate->key,
                basePriceCents: $basePrice->cents(),
                referenceDate: $this->clock->now(),
            ));
            if (!$voucherQuote->isValid) {
                return [
                    'redirect' => false,
                    'errors' => [$voucherQuote->errorMessage ?? 'Der eingegebene Gutscheincode ist ungueltig.'],
                    'statusCode' => Response::HTTP_UNPROCESSABLE_ENTITY,
                ];
            }
            $validatedVoucherCode = $voucherQuote->normalizedCode;
        }

        $purposeKey = is_string($formData['purpose'] ?? null) ? $formData['purpose'] : 'privat';
        $purposeLabel = self::PURPOSES[$purposeKey] ?? 'Privat';

        $effectiveCompany = $vehicleType->showsCompany() ? $company : null;

        $this->verificationService->createPendingAndSendEmail(
            templateKey: $templateKey,
            vehicleType: $vehicleType,
            purpose: $purposeLabel,
            validFrom: $validFrom,
            validUntil: $validUntil,
            firstName: $firstName,
            lastName: $lastName,
            email: $email,
            phone: $phone,
            company: $effectiveCompany,
            licensePlate: $licensePlate,
            plotNumber: $plotNumber,
            agreements: [
                'agb' => true,
                'privacy' => true,
                'garden_order' => true,
            ],
            baseUrl: $request->getSchemeAndHttpHost(),
            voucherCode: $validatedVoucherCode,
        );

        return [
            'redirect' => true,
            'errors' => [],
            'statusCode' => Response::HTTP_SEE_OTHER,
        ];
    }

    private function auditBlocked(
        string $action,
        string $layer,
        string $reasonCode,
        string $templateKey,
        ?string $emailDomain = null,
    ): void {
        $context = [
            'layer' => $layer,
            'reason_code' => $reasonCode,
            'template_key' => $templateKey,
        ];
        if ($emailDomain !== null) {
            $context['email_domain'] = $emailDomain;
        }

        $this->auditLogger->log(new AuditEntry(
            action: $action,
            actor: AuditActor::anonymous(),
            targetType: 'permit_application',
            targetId: null,
            context: $context,
        ));
    }

    private function parseDate(string $raw, \DateTimeZone $tz): ?\DateTimeImmutable
    {
        if (preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $raw) !== 1) {
            return null;
        }

        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $raw, $tz);
        if (!$parsed instanceof \DateTimeImmutable || $parsed->format('Y-m-d') !== $raw) {
            return null;
        }

        return $parsed->setTime(0, 0, 0);
    }

    /**
     * @return array<string, mixed>
     */
    private function extractPostPayload(Request $request): array
    {
        $contentType = strtolower((string) $request->headers->get('Content-Type', ''));
        if (str_contains($contentType, 'application/json')) {
            try {
                $decoded = json_decode($request->getContent(), true, 16, JSON_THROW_ON_ERROR);
                if (is_array($decoded)) {
                    /* @var array<string, mixed> $decoded */
                    return $decoded;
                }
            } catch (\JsonException) {
                return [];
            }
        }

        return $request->request->all();
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function extractApiCsrfToken(Request $request, array $payload): string
    {
        $headerToken = trim((string) $request->headers->get('X-CSRF-Token', ''));
        if ($headerToken !== '') {
            return $headerToken;
        }

        return is_string($payload['_token'] ?? null) ? trim($payload['_token']) : '';
    }

    private function ipRateLimitKey(Request $request, string $scope): string
    {
        $ip = $request->getClientIp() ?? 'unknown';

        return sprintf('%s:%s', $scope, hash('sha256', $ip));
    }
}
