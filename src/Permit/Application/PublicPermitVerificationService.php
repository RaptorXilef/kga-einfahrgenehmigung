<?php

declare(strict_types=1);

namespace App\Permit\Application;

use App\Contracts\Audit\AuditActor;
use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Contracts\Crypto\BlindIndexInterface;
use App\Contracts\Voucher\VoucherCheckoutPortInterface;
use App\Contracts\Voucher\VoucherQuoteRequest;
use App\Contracts\Voucher\VoucherRedemptionException;
use App\Permit\Domain\PermitBlindIndexContext;
use App\Permit\Domain\PermitCodeGenerator;
use App\Permit\Domain\PermitFinancialCalculator;
use App\Permit\Domain\PermitLifecycleState;
use App\Permit\Domain\PermitTemplateCatalog;
use App\Permit\Domain\VehicleType;
use App\Permit\Infrastructure\Persistence\Entity\PendingPermitVerificationEntity;
use App\Permit\Infrastructure\Persistence\Entity\PermitEntity;
use App\Permit\Infrastructure\Persistence\Repository\PendingPermitVerificationRepository;
use App\Permit\Infrastructure\Persistence\Repository\PermitRepository;
use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Domain\EmailAddress;
use App\SharedKernel\Domain\LicensePlate;
use App\SharedKernel\Domain\MoneyCents;
use App\SharedKernel\Domain\PermitCode;
use App\SharedKernel\Domain\PlotNumber;
use App\SharedKernel\Domain\Time\AppTimezone;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Uid\Uuid;
use Twig\Environment;

final readonly class PublicPermitVerificationService
{
    private const int VERIFICATION_TTL_MINUTES = 30;

    public function __construct(
        private PendingPermitVerificationRepository $verificationRepository,
        private PermitRepository $permitRepository,
        private EntityManagerInterface $entityManager,
        private BlindIndexInterface $blindIndex,
        private PermitTemplateCatalog $templateCatalog,
        private PermitFinancialCalculator $financialCalculator,
        private PermitCodeGenerator $codeGenerator,
        private VoucherCheckoutPortInterface $voucherCheckout,
        private ClockInterface $clock,
        private MailerInterface $mailer,
        private Environment $twig,
        private AuditLoggerInterface $auditLogger,
        #[Autowire(param: 'app.association_name')]
        private string $associationName,
        #[Autowire(param: 'app.mail_from')]
        private string $mailFrom,
        #[Autowire(param: 'app.max_plot_number')]
        private int $maxPlotNumber = 1270,
    ) {
    }

    /**
     * @param array<string, bool> $agreements
     */
    public function createPendingAndSendEmail(
        string $templateKey,
        VehicleType $vehicleType,
        string $purpose,
        \DateTimeImmutable $validFrom,
        \DateTimeImmutable $validUntil,
        string $firstName,
        string $lastName,
        EmailAddress $email,
        ?string $phone,
        ?string $company,
        ?LicensePlate $licensePlate,
        PlotNumber $plotNumber,
        array $agreements,
        string $baseUrl,
        ?string $voucherCode = null,
    ): PendingPermitVerificationEntity {
        $now = $this->clock->now();
        $template = $this->templateCatalog->get($templateKey);
        $basePrice = $this->financialCalculator->basePrice($template, $vehicleType);
        $finalPrice = $basePrice;
        $discountCents = 0;
        $normalizedVoucherCode = null;
        $voucherLabel = null;

        if ($voucherCode !== null && trim($voucherCode) !== '') {
            $quote = $this->voucherCheckout->previewQuote(new VoucherQuoteRequest(
                code: $voucherCode,
                templateKey: $template->key,
                basePriceCents: $basePrice->cents(),
                referenceDate: $now,
            ));
            if ($quote->isValid) {
                $normalizedVoucherCode = $quote->normalizedCode;
                $discountCents = $quote->discountCents;
                $finalPrice = MoneyCents::fromCents($quote->finalPriceCents);
                $voucherLabel = $quote->discountLabel;
            }
        }

        $rawToken = bin2hex(random_bytes(32));
        $shortCode = sprintf('%06d', random_int(0, 999999));

        $payload = [
            'template_key' => $template->key,
            'vehicle_type' => $vehicleType->value,
            'purpose' => $purpose,
            'valid_from' => $validFrom->setTimezone(AppTimezone::default())->format('Y-m-d'),
            'valid_until' => $validUntil->setTimezone(AppTimezone::default())->format('Y-m-d'),
            'price_cents' => $finalPrice->cents(),
            'voucher_code' => $normalizedVoucherCode,
            'discount_cents' => $discountCents,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email->toString(),
            'phone' => $phone,
            'company' => $company,
            'license_plate' => $licensePlate?->toDisplay(),
            'plot_number' => $plotNumber->toNormalized(),
            'agreements' => $agreements,
        ];

        $payloadJson = json_encode($payload, JSON_THROW_ON_ERROR);

        $plateBlindIndex = $licensePlate !== null
            ? $this->blindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, $licensePlate->toNormalized())
            : null;
        $emailBlindIndex = $this->blindIndex->compute(PermitBlindIndexContext::EMAIL, $email->toString());

        $verification = new PendingPermitVerificationEntity(
            id: Uuid::v4()->toRfc4122(),
            tokenHash: hash('sha256', $rawToken),
            shortCodeHash: hash('sha256', $shortCode),
            plotNumber: $plotNumber->toNormalized(),
            licensePlateBlindIndex: $plateBlindIndex,
            emailBlindIndex: $emailBlindIndex,
            validFrom: $validFrom,
            validUntil: $validUntil,
            payloadJson: $payloadJson,
            expiresAt: $now->modify(sprintf('+%d minutes', self::VERIFICATION_TTL_MINUTES)),
            now: $now,
        );

        $this->verificationRepository->save($verification);

        $verifyUrl = sprintf('%s/verify?token=%s', rtrim($baseUrl, '/'), rawurlencode($rawToken));
        $expiresAtLocal = $verification->getExpiresAt()->setTimezone(AppTimezone::default())->format('d.m.Y H:i');
        $discountFormatted = MoneyCents::fromCents($discountCents)->toEuroFormatted();

        $htmlBody = $this->twig->render('emails/permit_verification.html.twig', [
            'association_name' => $this->associationName,
            'applicant_name' => trim($firstName.' '.$lastName),
            'template_label' => $template->label,
            'valid_from' => $validFrom->setTimezone(AppTimezone::default())->format('d.m.Y'),
            'valid_until' => $validUntil->setTimezone(AppTimezone::default())->format('d.m.Y'),
            'plot_number' => $plotNumber->toDisplay(),
            'price_formatted' => $finalPrice->toEuroFormatted(),
            'base_price_formatted' => $basePrice->toEuroFormatted(),
            'voucher_code' => $normalizedVoucherCode,
            'voucher_label' => $voucherLabel,
            'discount_cents' => $discountCents,
            'discount_formatted' => $discountFormatted,
            'verify_url' => $verifyUrl,
            'short_code' => $shortCode,
            'expires_at' => $expiresAtLocal,
        ]);

        $textLines = [
            sprintf('%s - Bestaetigung Ihrer Einfahrgenehmigung', $this->associationName),
            '',
            sprintf('Guten Tag %s,', trim($firstName.' '.$lastName)),
            '',
            'bitte bestaetigen Sie Ihre E-Mail-Adresse, um Ihren Antrag auf Einfahrgenehmigung abzuschliessen.',
            sprintf('Vorlage: %s', $template->label),
            sprintf(
                'Zeitraum: %s bis %s | Parzelle: %s | Gebuehr: %s',
                $validFrom->setTimezone(AppTimezone::default())->format('d.m.Y'),
                $validUntil->setTimezone(AppTimezone::default())->format('d.m.Y'),
                $plotNumber->toDisplay(),
                $finalPrice->toEuroFormatted(),
            ),
        ];

        if ($normalizedVoucherCode !== null && $discountCents > 0) {
            $textLines[] = sprintf(
                'Gutschein: %s (Rabatt: -%s, regulaer: %s)',
                $normalizedVoucherCode,
                $discountFormatted,
                $basePrice->toEuroFormatted(),
            );
        }

        $textLines = array_merge($textLines, [
            '',
            'Direktlink zur Bestaetigung:',
            $verifyUrl,
            '',
            sprintf('Alternativ koennen Sie diesen 6-stelligen Bestaetigungscode auf der Webseite eingeben: %s', $shortCode),
            sprintf('Gueltig bis: %s Uhr', $expiresAtLocal),
        ]);

        $textBody = implode("\n", $textLines);

        $message = (new Email())
            ->from(new Address($this->mailFrom, $this->associationName))
            ->to($email->toString())
            ->subject(sprintf('[%s] Bitte bestaetigen Sie Ihren Antrag auf Einfahrgenehmigung', $this->associationName))
            ->text($textBody)
            ->html($htmlBody);

        $this->mailer->send($message);

        return $verification;
    }

    public function verifyByToken(string $rawToken): ?PermitEntity
    {
        $trimmed = trim($rawToken);
        if ($trimmed === '' || preg_match('/^[a-f0-9]{64}$/i', $trimmed) !== 1) {
            return null;
        }

        $now = $this->clock->now();
        $verification = $this->verificationRepository->findValidByTokenHash(
            hash('sha256', strtolower($trimmed)),
            $now,
        );

        if ($verification === null || $verification->getStage() !== PendingPermitVerificationEntity::STAGE_PENDING) {
            return null;
        }

        return $this->consumeVerification($verification, $now);
    }

    public function verifyByShortCode(EmailAddress $email, string $rawShortCode): ?PermitEntity
    {
        $cleanCode = preg_replace('/\s+/', '', trim($rawShortCode)) ?? '';
        if (preg_match('/^[0-9]{6}$/', $cleanCode) !== 1) {
            return null;
        }

        $now = $this->clock->now();
        $emailBlindIndexes = $this->blindIndex->computeAllForLookup(
            PermitBlindIndexContext::EMAIL,
            $email->toString(),
        );

        $verification = $this->verificationRepository->findValidPendingByShortCodeAndEmailBlindIndexes(
            hash('sha256', $cleanCode),
            $emailBlindIndexes,
            $now,
        );

        if ($verification === null) {
            return null;
        }

        return $this->consumeVerification($verification, $now);
    }

    private function consumeVerification(
        PendingPermitVerificationEntity $verification,
        \DateTimeImmutable $now,
    ): ?PermitEntity {
        /** @var array<string, mixed> $payload */
        $payload = json_decode($verification->getPayloadJson(), true, 16, JSON_THROW_ON_ERROR);
        $verificationId = $verification->getId();
        $fallbackPlotNumber = $verification->getPlotNumber();

        $templateKey = is_string($payload['template_key'] ?? null) ? $payload['template_key'] : 'std_7';
        $template = $this->templateCatalog->get($templateKey);
        $vehicleType = VehicleType::from(is_string($payload['vehicle_type'] ?? null) ? $payload['vehicle_type'] : VehicleType::PKW->value);
        $purpose = is_string($payload['purpose'] ?? null) ? $payload['purpose'] : 'Privat';

        $berlinTz = AppTimezone::default();
        $validFrom = new \DateTimeImmutable(($payload['valid_from'] ?? $now->setTimezone($berlinTz)->format('Y-m-d')).' 00:00:00', $berlinTz);
        $validUntil = new \DateTimeImmutable(($payload['valid_until'] ?? $validFrom->format('Y-m-d')).' 00:00:00', $berlinTz);

        $basePrice = $this->financialCalculator->basePrice($template, $vehicleType);
        $draftVoucherCode = is_string($payload['voucher_code'] ?? null) && trim($payload['voucher_code']) !== ''
            ? trim($payload['voucher_code'])
            : null;

        $firstName = is_string($payload['first_name'] ?? null) ? $payload['first_name'] : '';
        $lastName = is_string($payload['last_name'] ?? null) ? $payload['last_name'] : '';
        $email = EmailAddress::fromString(is_string($payload['email'] ?? null) ? $payload['email'] : '');
        $phone = is_string($payload['phone'] ?? null) && trim($payload['phone']) !== '' ? trim($payload['phone']) : null;
        $company = is_string($payload['company'] ?? null) && trim($payload['company']) !== '' ? trim($payload['company']) : null;
        $plateRaw = is_string($payload['license_plate'] ?? null) && trim($payload['license_plate']) !== '' ? trim($payload['license_plate']) : null;
        $licensePlate = $plateRaw !== null ? LicensePlate::fromString($plateRaw) : null;
        $plotNumber = PlotNumber::fromString(is_string($payload['plot_number'] ?? null) ? $payload['plot_number'] : $fallbackPlotNumber, $this->maxPlotNumber);

        /** @var array<string, bool> $agreements */
        $agreements = [];
        if (is_array($payload['agreements'] ?? null)) {
            foreach ($payload['agreements'] as $key => $val) {
                if (is_string($key)) {
                    $agreements[$key] = (bool) $val;
                }
            }
        }

        $permitCode = $this->generateUniquePermitCode($plotNumber, $licensePlate, $vehicleType);

        $plateBlindIndex = $licensePlate !== null
            ? $this->blindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, $licensePlate->toNormalized())
            : null;
        $emailBlindIndex = $this->blindIndex->compute(PermitBlindIndexContext::EMAIL, $email->toString());

        $permitId = Uuid::v4()->toRfc4122();
        $nowUtcStr = $now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $redeemedVoucherId = null;

        /* @var PermitEntity|null $createdPermit */
        try {
            $createdPermit = $this->entityManager->wrapInTransaction(function () use (
                $verification,
                $verificationId,
                $nowUtcStr,
                $draftVoucherCode,
                $template,
                $basePrice,
                $now,
                $permitId,
                $permitCode,
                $vehicleType,
                $purpose,
                $validFrom,
                $validUntil,
                $firstName,
                $lastName,
                $email,
                $phone,
                $company,
                $licensePlate,
                $plotNumber,
                $plateBlindIndex,
                $emailBlindIndex,
                $agreements,
                &$redeemedVoucherId,
            ): ?PermitEntity {
                $connection = $this->entityManager->getConnection();

                // 1. Atomic claim of pending_permit_verifications row (prevents concurrent double-click race).
                $claimedRows = $connection->executeStatement(
                    'DELETE FROM pending_permit_verifications WHERE id = :id AND stage = :pendingStage AND expires_at > :nowUtc',
                    [
                        'id' => $verificationId,
                        'pendingStage' => PendingPermitVerificationEntity::STAGE_PENDING,
                        'nowUtc' => $nowUtcStr,
                    ],
                );

                $this->entityManager->detach($verification);

                if ((int) $claimedRows !== 1) {
                    return null;
                }

                // 2. Atomic voucher redemption inside the exact same DBAL transaction (zero TOCTOU).
                $finalPrice = $basePrice;
                $discountCents = 0;
                $appliedVoucherCode = null;

                if ($draftVoucherCode !== null) {
                    $quote = $this->voucherCheckout->redeemAtomically(
                        new VoucherQuoteRequest(
                            code: $draftVoucherCode,
                            templateKey: $template->key,
                            basePriceCents: $basePrice->cents(),
                            referenceDate: $now,
                        ),
                        $permitId,
                    );
                    $finalPrice = MoneyCents::fromCents($quote->finalPriceCents);
                    $discountCents = $quote->discountCents;
                    $appliedVoucherCode = $quote->normalizedCode;
                    $redeemedVoucherId = $quote->voucherId;
                }

                $paymentStatus = $this->financialCalculator->initialPaymentStatus($finalPrice);

                $permit = new PermitEntity(
                    id: $permitId,
                    code: $permitCode->value(),
                    lifecycleState: PermitLifecycleState::ACTIVE,
                    paymentStatus: $paymentStatus,
                    templateKey: $template->key,
                    vehicleType: $vehicleType,
                    purpose: $purpose,
                    validFrom: $validFrom,
                    validUntil: $validUntil,
                    priceCents: $finalPrice->cents(),
                    firstName: $firstName,
                    lastName: $lastName,
                    email: $email->toString(),
                    phone: $phone,
                    company: $company,
                    licensePlate: $licensePlate?->toDisplay(),
                    internalComment: null,
                    plotNumber: $plotNumber->toNormalized(),
                    licensePlateBlindIndex: $plateBlindIndex,
                    emailBlindIndex: $emailBlindIndex,
                    now: $now,
                    voucherCode: $appliedVoucherCode,
                    discountCents: $discountCents,
                    agreementsJson: $agreements !== [] ? $agreements : null,
                );

                $this->entityManager->persist($permit);
                $this->entityManager->flush();

                return $permit;
            });
        } catch (VoucherRedemptionException $e) {
            $this->auditLogger->log(new AuditEntry(
                action: 'voucher.redemption_failed',
                actor: AuditActor::anonymous(),
                targetType: 'voucher',
                targetId: null,
                context: [
                    'error_code' => $e->errorCode,
                    'template_key' => $template->key,
                ],
            ));

            throw $e;
        }

        if ($createdPermit === null) {
            return null;
        }

        if ($createdPermit->getVoucherCode() !== null) {
            $this->auditLogger->log(new AuditEntry(
                action: 'voucher.redeemed',
                actor: AuditActor::anonymous(),
                targetType: 'voucher',
                targetId: $redeemedVoucherId,
                context: [
                    'voucher_code' => $createdPermit->getVoucherCode(),
                    'permit_code' => $createdPermit->getCode(),
                    'discount_cents' => $createdPermit->getDiscountCents(),
                    'final_price_cents' => $createdPermit->getPriceCents(),
                ],
            ));
        }

        $this->auditLogger->log(new AuditEntry(
            action: 'permit.created_public',
            actor: AuditActor::anonymous(),
            targetType: 'permit',
            targetId: $createdPermit->getCode(),
            context: [
                'permit_code' => $createdPermit->getCode(),
                'template_key' => $createdPermit->getTemplateKey(),
                'vehicle_type' => $createdPermit->getVehicleType()->value,
                'payment_status' => $createdPermit->getPaymentStatus()->value,
                'voucher_code' => $createdPermit->getVoucherCode(),
                'discount_cents' => $createdPermit->getDiscountCents(),
            ],
        ));

        return $createdPermit;
    }

    private function generateUniquePermitCode(
        PlotNumber $plotNumber,
        ?LicensePlate $licensePlate,
        VehicleType $vehicleType,
    ): PermitCode {
        for ($attempt = 0; $attempt < 15; ++$attempt) {
            $candidate = $this->codeGenerator->generate($plotNumber, $licensePlate, $vehicleType);
            if (!$this->permitRepository->existsByCode($candidate)) {
                return $candidate;
            }
        }

        throw new \RuntimeException('Eindeutiger Genehmigungscode konnte nach mehreren Versuchen nicht erzeugt werden.');
    }
}
