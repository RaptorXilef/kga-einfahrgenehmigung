<?php

declare(strict_types=1);

namespace App\Permit\Application;

use App\Contracts\Audit\AuditActor;
use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Contracts\Crypto\BlindIndexInterface;
use App\Permit\Domain\PermitBlindIndexContext;
use App\Permit\Domain\PermitCodeGenerator;
use App\Permit\Domain\PermitDomainException;
use App\Permit\Domain\PermitFinancialCalculator;
use App\Permit\Domain\PermitLifecyclePolicy;
use App\Permit\Domain\PermitLifecycleState;
use App\Permit\Domain\PermitPaymentStatus;
use App\Permit\Domain\PermitTemplate;
use App\Permit\Domain\PermitTemplateCatalog;
use App\Permit\Domain\VehicleType;
use App\Permit\Infrastructure\Persistence\Entity\PermitEntity;
use App\Permit\Infrastructure\Persistence\Repository\PermitRepository;
use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Domain\EmailAddress;
use App\SharedKernel\Domain\LicensePlate;
use App\SharedKernel\Domain\MoneyCents;
use App\SharedKernel\Domain\PermitCode;
use App\SharedKernel\Domain\PlotNumber;
use App\SharedKernel\Domain\Time\AppTimezone;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;

final readonly class PermitAdminService
{
    /** @var array<string, string> */
    public const array PURPOSES = [
        'bau' => 'Baumassnahmen (genehmigt)',
        'abriss' => 'Abriss',
        'liefer' => 'Lieferung',
        'entsorg' => 'Entsorgung / Abfuhr',
        'privat' => 'Privat / Sonstiges',
    ];

    public function __construct(
        private PermitRepository $permitRepository,
        private PermitTemplateCatalog $templateCatalog,
        private PermitFinancialCalculator $financialCalculator,
        private PermitLifecyclePolicy $lifecyclePolicy,
        private PermitCodeGenerator $codeGenerator,
        private BlindIndexInterface $blindIndex,
        private AuditLoggerInterface $auditLogger,
        private ClockInterface $clock,
        #[Autowire(param: 'app.max_plot_number')]
        private int $maxPlotNumber = 1270,
    ) {
    }

    public function createManual(PermitAdminInput $input, AuditActor $actor, ?string $ipAddress): PermitEntity
    {
        $parsed = $this->validateAndNormalize($input);
        $now = $this->clock->now();

        $code = $this->generateUniqueCode($parsed['plot'], $parsed['plate'], $parsed['vehicleType']);
        $plateBlindIndex = $parsed['plate'] !== null
            ? $this->blindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, $parsed['plate']->toNormalized())
            : null;
        $emailBlindIndex = $parsed['email'] !== null
            ? $this->blindIndex->compute(PermitBlindIndexContext::EMAIL, $parsed['email']->toString())
            : null;

        $paymentStatus = $this->resolveInitialPaymentStatus($input->initialPaymentStatus, $parsed['price']);

        $permit = new PermitEntity(
            id: Uuid::v4()->toRfc4122(),
            code: $code->value(),
            lifecycleState: PermitLifecycleState::ACTIVE,
            paymentStatus: $paymentStatus === PermitPaymentStatus::PAID ? PermitPaymentStatus::UNPAID : $paymentStatus,
            templateKey: $parsed['template']->key,
            vehicleType: $parsed['vehicleType'],
            purpose: $parsed['purposeLabel'],
            validFrom: $parsed['validFrom'],
            validUntil: $parsed['validUntil'],
            priceCents: $parsed['price']->cents(),
            firstName: $parsed['firstName'],
            lastName: $parsed['lastName'],
            email: $parsed['email']?->toString(),
            phone: $parsed['phone'],
            company: $parsed['company'],
            licensePlate: $parsed['plate']?->toDisplay(),
            internalComment: $parsed['internalComment'],
            plotNumber: $parsed['plot']->toNormalized(),
            licensePlateBlindIndex: $plateBlindIndex,
            emailBlindIndex: $emailBlindIndex,
            now: $now,
        );

        if ($paymentStatus === PermitPaymentStatus::PAID) {
            $permit->markPaid($now);
        }

        $this->permitRepository->save($permit);

        $this->auditLogger->log(new AuditEntry(
            action: 'permit.created_manual',
            actor: $actor,
            targetType: 'permit',
            targetId: $permit->getId(),
            context: [
                'permit_code' => $permit->getCode(),
                'permit_id' => $permit->getId(),
                'template_key' => $permit->getTemplateKey(),
                'vehicle_type' => $permit->getVehicleType()->value,
                'payment_status' => $permit->getPaymentStatus()->value,
                'price_cents' => $permit->getPriceCents(),
                'has_license_plate' => $plateBlindIndex !== null,
                'has_email' => $emailBlindIndex !== null,
            ],
            ipAddress: $ipAddress,
        ));

        return $permit;
    }

    public function update(PermitEntity $permit, PermitAdminInput $input, AuditActor $actor, ?string $ipAddress): PermitEntity
    {
        $this->lifecyclePolicy->assertCanEdit($permit->getLifecycleState(), $permit->isAnonymized());

        $parsed = $this->validateAndNormalize($input);
        $now = $this->clock->now();

        $oldPlateIndex = $permit->getLicensePlateBlindIndex();
        $oldEmailIndex = $permit->getEmailBlindIndex();
        $oldPlot = $permit->getPlotNumber();

        $plateBlindIndex = $parsed['plate'] !== null
            ? $this->blindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, $parsed['plate']->toNormalized())
            : null;
        $emailBlindIndex = $parsed['email'] !== null
            ? $this->blindIndex->compute(PermitBlindIndexContext::EMAIL, $parsed['email']->toString())
            : null;

        $permit->updateAdminDetails(
            templateKey: $parsed['template']->key,
            vehicleType: $parsed['vehicleType'],
            purpose: $parsed['purposeLabel'],
            validFrom: $parsed['validFrom'],
            validUntil: $parsed['validUntil'],
            priceCents: $parsed['price']->cents(),
            firstName: $parsed['firstName'],
            lastName: $parsed['lastName'],
            email: $parsed['email']?->toString(),
            emailBlindIndex: $emailBlindIndex,
            phone: $parsed['phone'],
            company: $parsed['company'],
            licensePlate: $parsed['plate']?->toDisplay(),
            licensePlateBlindIndex: $plateBlindIndex,
            plotNumber: $parsed['plot']->toNormalized(),
            internalComment: $parsed['internalComment'],
            at: $now,
        );

        $this->permitRepository->save($permit);

        $this->auditLogger->log(new AuditEntry(
            action: 'permit.updated',
            actor: $actor,
            targetType: 'permit',
            targetId: $permit->getId(),
            context: [
                'permit_code' => $permit->getCode(),
                'permit_id' => $permit->getId(),
                'template_key' => $permit->getTemplateKey(),
                'vehicle_type' => $permit->getVehicleType()->value,
                'price_cents' => $permit->getPriceCents(),
                'plate_changed' => $oldPlateIndex !== $plateBlindIndex,
                'email_changed' => $oldEmailIndex !== $emailBlindIndex,
                'plot_changed' => $oldPlot !== $permit->getPlotNumber(),
            ],
            ipAddress: $ipAddress,
        ));

        return $permit;
    }

    public function updatePaymentStatus(
        PermitEntity $permit,
        string $targetStatus,
        AuditActor $actor,
        ?string $ipAddress,
    ): void {
        $previous = $permit->getPaymentStatus();
        $now = $this->clock->now();

        match ($targetStatus) {
            PermitPaymentStatus::PAID->value => (function () use ($permit, $previous, $now): void {
                $this->lifecyclePolicy->assertCanMarkPaid($permit->getLifecycleState(), $previous, $permit->isAnonymized());
                $permit->markPaid($now);
            })(),
            PermitPaymentStatus::UNPAID->value => (function () use ($permit, $previous, $now): void {
                $this->lifecyclePolicy->assertCanMarkUnpaid($permit->getLifecycleState(), $previous, $permit->isAnonymized());
                $permit->markUnpaid($now);
            })(),
            PermitPaymentStatus::WAIVED->value => (function () use ($permit, $previous, $now): void {
                $this->lifecyclePolicy->assertCanWaivePayment($permit->getLifecycleState(), $previous, $permit->isAnonymized());
                $permit->waivePayment($now);
            })(),
            default => throw new PermitDomainException('Unbekannter Zahlungsstatus.'),
        };

        $this->permitRepository->save($permit);

        $this->auditLogger->log(new AuditEntry(
            action: 'permit.payment_updated',
            actor: $actor,
            targetType: 'permit',
            targetId: $permit->getId(),
            context: [
                'permit_code' => $permit->getCode(),
                'permit_id' => $permit->getId(),
                'previous_status' => $previous->value,
                'new_status' => $permit->getPaymentStatus()->value,
                'paid_at_set' => $permit->getPaidAt() !== null,
            ],
            ipAddress: $ipAddress,
        ));
    }

    public function suspend(PermitEntity $permit, string $reason, AuditActor $actor, ?string $ipAddress): void
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new PermitDomainException('Bitte geben Sie einen internen Sperrgrund an.');
        }

        if (mb_strlen($trimmedReason, 'UTF-8') > 500) {
            throw new PermitDomainException('Der Sperrgrund darf maximal 500 Zeichen lang sein.');
        }

        $this->lifecyclePolicy->assertCanSuspend(
            $permit->getLifecycleState(),
            $permit->isSuspended(),
            $permit->isAnonymized(),
        );

        $permit->suspend($trimmedReason, $this->clock->now());
        $this->permitRepository->save($permit);

        $this->auditLogger->log(new AuditEntry(
            action: 'permit.suspended',
            actor: $actor,
            targetType: 'permit',
            targetId: $permit->getId(),
            context: [
                'permit_code' => $permit->getCode(),
                'permit_id' => $permit->getId(),
                'has_reason' => true,
            ],
            ipAddress: $ipAddress,
        ));
    }

    public function unsuspend(PermitEntity $permit, AuditActor $actor, ?string $ipAddress): void
    {
        $this->lifecyclePolicy->assertCanUnsuspend(
            $permit->getLifecycleState(),
            $permit->isSuspended(),
            $permit->isAnonymized(),
        );

        $permit->unsuspend($this->clock->now());
        $this->permitRepository->save($permit);

        $this->auditLogger->log(new AuditEntry(
            action: 'permit.unsuspended',
            actor: $actor,
            targetType: 'permit',
            targetId: $permit->getId(),
            context: [
                'permit_code' => $permit->getCode(),
                'permit_id' => $permit->getId(),
            ],
            ipAddress: $ipAddress,
        ));
    }

    public function archive(PermitEntity $permit, AuditActor $actor, ?string $ipAddress): void
    {
        $previousState = $permit->getLifecycleState();
        $this->lifecyclePolicy->assertCanArchive($previousState, $permit->isAnonymized());

        $permit->archive($this->clock->now());
        $this->permitRepository->save($permit);

        $this->auditLogger->log(new AuditEntry(
            action: 'permit.archived',
            actor: $actor,
            targetType: 'permit',
            targetId: $permit->getId(),
            context: [
                'permit_code' => $permit->getCode(),
                'permit_id' => $permit->getId(),
                'previous_state' => $previousState->value,
                'new_state' => $permit->getLifecycleState()->value,
            ],
            ipAddress: $ipAddress,
        ));
    }

    public function cancel(PermitEntity $permit, AuditActor $actor, ?string $ipAddress): void
    {
        $previousState = $permit->getLifecycleState();
        $this->lifecyclePolicy->assertCanCancel($previousState, $permit->isAnonymized());

        $permit->cancel($this->clock->now());
        $this->permitRepository->save($permit);

        $this->auditLogger->log(new AuditEntry(
            action: 'permit.cancelled',
            actor: $actor,
            targetType: 'permit',
            targetId: $permit->getId(),
            context: [
                'permit_code' => $permit->getCode(),
                'permit_id' => $permit->getId(),
                'previous_state' => $previousState->value,
                'new_state' => $permit->getLifecycleState()->value,
            ],
            ipAddress: $ipAddress,
        ));
    }

    public function anonymize(PermitEntity $permit, AuditActor $actor, ?string $ipAddress): void
    {
        $this->lifecyclePolicy->assertCanAnonymize($permit->isAnonymized());

        $permit->applyAnonymization($this->clock->now());
        $this->permitRepository->save($permit);

        $this->auditLogger->log(new AuditEntry(
            action: 'permit.anonymized',
            actor: $actor,
            targetType: 'permit',
            targetId: $permit->getId(),
            context: [
                'permit_code' => $permit->getCode(),
                'permit_id' => $permit->getId(),
                'is_anonymized' => true,
            ],
            ipAddress: $ipAddress,
        ));
    }

    /**
     * @return array{
     *     template: PermitTemplate,
     *     vehicleType: VehicleType,
     *     purposeLabel: string,
     *     validFrom: \DateTimeImmutable,
     *     validUntil: \DateTimeImmutable,
     *     plot: PlotNumber,
     *     plate: ?LicensePlate,
     *     company: ?string,
     *     firstName: string,
     *     lastName: string,
     *     email: ?EmailAddress,
     *     phone: ?string,
     *     internalComment: ?string,
     *     price: MoneyCents
     * }
     */
    private function validateAndNormalize(PermitAdminInput $input): array
    {
        $errors = [];

        $template = null;
        $templateKey = trim($input->templateKey);
        if (!$this->templateCatalog->has($templateKey)) {
            $errors[] = 'Bitte waehlen Sie eine gueltige Genehmigungsvorlage.';
        } else {
            $template = $this->templateCatalog->get($templateKey);
        }

        $vehicleType = VehicleType::tryFrom(trim($input->vehicleType));
        if ($vehicleType === null) {
            $errors[] = 'Bitte waehlen Sie einen gueltigen Fahrzeugtyp.';
        }

        $rawPurpose = trim($input->purpose);
        $purposeLabel = self::PURPOSES[$rawPurpose] ?? ($rawPurpose !== '' ? $rawPurpose : self::PURPOSES['privat']);
        if (mb_strlen($purposeLabel, 'UTF-8') > 120) {
            $errors[] = 'Der Einfahrtzweck darf maximal 120 Zeichen lang sein.';
        }

        $berlinTz = AppTimezone::default();
        $validFrom = $this->parseDate($input->validFrom, $berlinTz);
        if ($validFrom === null) {
            $errors[] = 'Bitte geben Sie ein gueltiges Startdatum (JJJJ-MM-TT) an.';
        }

        $validUntil = null;
        if ($template !== null && $validFrom !== null) {
            if ($template->isCustomDuration()) {
                $customEnd = $this->parseDate($input->validUntil, $berlinTz);
                if ($customEnd === null) {
                    $errors[] = 'Fuer Spezialzeitraeume ist ein gueltiges Enddatum erforderlich.';
                } else {
                    try {
                        $validUntil = $template->computeEndDate($validFrom, $customEnd);
                    } catch (PermitDomainException) {
                        $errors[] = 'Das Enddatum darf nicht vor dem Startdatum liegen.';
                    }
                }
            } else {
                $validUntil = $template->computeEndDate($validFrom);
            }
        }

        $plot = null;
        try {
            $plot = PlotNumber::fromString($input->plotNumber, $this->maxPlotNumber);
        } catch (\InvalidArgumentException) {
            $errors[] = sprintf('Bitte geben Sie eine gueltige Parzellennummer zwischen 1 und %d an.', $this->maxPlotNumber);
        }

        $plate = null;
        $rawPlate = trim($input->licensePlate);
        if ($rawPlate !== '') {
            try {
                $plate = LicensePlate::fromString($rawPlate);
            } catch (\InvalidArgumentException) {
                $errors[] = 'Bitte geben Sie ein gueltiges Kfz-Kennzeichen ein (z. B. B-AB 1234).';
            }
        } elseif ($vehicleType !== null && $vehicleType->requiresLicensePlate()) {
            $errors[] = 'Fuer Privat-PKW ist ein Kfz-Kennzeichen erforderlich.';
        }

        $firstName = trim($input->firstName);
        if ($firstName === '' || mb_strlen($firstName, 'UTF-8') > 80) {
            $errors[] = 'Bitte geben Sie einen gueltigen Vornamen an (max. 80 Zeichen).';
        }

        $lastName = trim($input->lastName);
        if ($lastName === '' || mb_strlen($lastName, 'UTF-8') > 80) {
            $errors[] = 'Bitte geben Sie einen gueltigen Nachnamen an (max. 80 Zeichen).';
        }

        $email = null;
        $rawEmail = trim($input->email);
        if ($rawEmail !== '') {
            try {
                $email = EmailAddress::fromString($rawEmail);
            } catch (\InvalidArgumentException) {
                $errors[] = 'Bitte geben Sie eine gueltige E-Mail-Adresse ein oder lassen Sie das Feld leer.';
            }
        }

        $phone = trim($input->phone);
        if ($phone !== '' && mb_strlen($phone, 'UTF-8') > 40) {
            $errors[] = 'Die Telefonnummer darf maximal 40 Zeichen lang sein.';
        }

        $company = trim($input->company);
        if ($vehicleType !== null && !$vehicleType->showsCompany()) {
            $company = '';
        } elseif ($company !== '' && mb_strlen($company, 'UTF-8') > 120) {
            $errors[] = 'Der Firmenname darf maximal 120 Zeichen lang sein.';
        }

        $internalComment = trim($input->internalComment);
        if ($internalComment !== '' && mb_strlen($internalComment, 'UTF-8') > 1000) {
            $errors[] = 'Der interne Hinweis darf maximal 1000 Zeichen lang sein.';
        }

        $price = MoneyCents::zero();
        if ($template !== null && $vehicleType !== null) {
            $rawPrice = trim($input->priceEuro);
            if ($rawPrice !== '') {
                try {
                    $price = MoneyCents::fromEuroDecimalString($rawPrice);
                } catch (\InvalidArgumentException) {
                    $errors[] = 'Ungueltiger Betrag. Bitte geben Sie einen gueltigen Euro-Betrag ein (z. B. 10,00).';
                }
            } else {
                $price = $this->financialCalculator->basePrice($template, $vehicleType);
            }
        }

        if ($errors !== []) {
            throw new PermitAdminValidationException($errors);
        }

        assert($template instanceof PermitTemplate);
        assert($vehicleType instanceof VehicleType);
        assert($validFrom instanceof \DateTimeImmutable);
        assert($validUntil instanceof \DateTimeImmutable);
        assert($plot instanceof PlotNumber);

        return [
            'template' => $template,
            'vehicleType' => $vehicleType,
            'purposeLabel' => $purposeLabel,
            'validFrom' => $validFrom,
            'validUntil' => $validUntil,
            'plot' => $plot,
            'plate' => $plate,
            'company' => $company !== '' ? $company : null,
            'firstName' => $firstName,
            'lastName' => $lastName,
            'email' => $email,
            'phone' => $phone !== '' ? $phone : null,
            'internalComment' => $internalComment !== '' ? $internalComment : null,
            'price' => $price,
        ];
    }

    private function resolveInitialPaymentStatus(string $requested, MoneyCents $price): PermitPaymentStatus
    {
        return match (trim($requested)) {
            PermitPaymentStatus::PAID->value => PermitPaymentStatus::PAID,
            PermitPaymentStatus::UNPAID->value => $price->isZero() ? PermitPaymentStatus::FREE : PermitPaymentStatus::UNPAID,
            PermitPaymentStatus::WAIVED->value => PermitPaymentStatus::WAIVED,
            PermitPaymentStatus::FREE->value => PermitPaymentStatus::FREE,
            default => $this->financialCalculator->initialPaymentStatus($price),
        };
    }

    private function parseDate(string $raw, \DateTimeZone $tz): ?\DateTimeImmutable
    {
        $trimmed = trim($raw);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) !== 1) {
            return null;
        }

        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed, $tz);
        if ($parsed === false || $parsed->format('Y-m-d') !== $trimmed) {
            return null;
        }

        return $parsed;
    }

    private function generateUniqueCode(
        PlotNumber $plot,
        ?LicensePlate $plate,
        VehicleType $vehicleType,
    ): PermitCode {
        for ($attempt = 0; $attempt < 10; ++$attempt) {
            $candidate = $this->codeGenerator->generate($plot, $plate, $vehicleType);
            if (!$this->permitRepository->existsByCode($candidate)) {
                return $candidate;
            }
        }

        throw new PermitDomainException('Es konnte kein eindeutiger Genehmigungscode erzeugt werden.');
    }
}
