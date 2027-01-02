<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Persistence\Entity;

use App\Permit\Domain\PermitCheckSnapshot;
use App\Permit\Domain\PermitLifecycleState;
use App\Permit\Domain\PermitPaymentStatus;
use App\Permit\Domain\VehicleType;
use App\Permit\Infrastructure\Persistence\Repository\PermitRepository;
use App\SharedKernel\Domain\Attribute\EncryptedField;
use App\SharedKernel\Domain\PermitCode;
use App\SharedKernel\Domain\Time\AppTimezone;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PermitRepository::class)]
#[ORM\Table(name: 'permits')]
#[ORM\UniqueConstraint(name: 'uniq_permits_code', columns: ['code'])]
#[ORM\Index(name: 'idx_permits_lifecycle_state', columns: ['lifecycle_state'])]
#[ORM\Index(name: 'idx_permits_payment_status', columns: ['payment_status'])]
#[ORM\Index(name: 'idx_permits_is_anonymized', columns: ['is_anonymized'])]
#[ORM\Index(name: 'idx_permits_valid_from', columns: ['valid_from'])]
#[ORM\Index(name: 'idx_permits_valid_until', columns: ['valid_until'])]
#[ORM\Index(name: 'idx_permits_plot_number', columns: ['plot_number'])]
#[ORM\Index(name: 'idx_permits_license_plate_bi', columns: ['license_plate_blind_index'])]
#[ORM\Index(name: 'idx_permits_email_bi', columns: ['email_blind_index'])]
#[ORM\Index(name: 'idx_permits_created_at', columns: ['created_at'])]
#[ORM\Index(name: 'idx_permits_lifecycle_dates', columns: ['lifecycle_state', 'valid_from', 'valid_until'])]
#[ORM\Index(name: 'idx_permits_payment_lifecycle', columns: ['payment_status', 'lifecycle_state'])]
#[ORM\Index(name: 'idx_permits_payment_paid_at', columns: ['payment_status', 'paid_at'])]
#[ORM\Index(name: 'idx_permits_plot_dates', columns: ['plot_number', 'lifecycle_state', 'valid_from', 'valid_until'])]
class PermitEntity
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', type: Types::STRING, length: 36)]
    private string $id;

    #[ORM\Column(name: 'code', type: Types::STRING, length: 50)]
    private string $code;

    #[ORM\Column(name: 'lifecycle_state', type: Types::STRING, length: 20)]
    private string $lifecycleState;

    #[ORM\Column(name: 'payment_status', type: Types::STRING, length: 20)]
    private string $paymentStatus;

    #[ORM\Column(name: 'is_suspended', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $isSuspended = false;

    #[EncryptedField]
    #[ORM\Column(name: 'suspension_reason', type: Types::TEXT, nullable: true)]
    private ?string $suspensionReason = null;

    #[ORM\Column(name: 'is_anonymized', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $isAnonymized = false;

    #[ORM\Column(name: 'anonymized_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $anonymizedAt = null;

    #[ORM\Column(name: 'template_key', type: Types::STRING, length: 40)]
    private string $templateKey;

    #[ORM\Column(name: 'vehicle_type', type: Types::STRING, length: 20)]
    private string $vehicleType;

    #[ORM\Column(name: 'purpose', type: Types::STRING, length: 120)]
    private string $purpose;

    #[ORM\Column(name: 'valid_from', type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $validFrom;

    #[ORM\Column(name: 'valid_until', type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $validUntil;

    #[ORM\Column(name: 'price_cents', type: Types::INTEGER, options: ['default' => 0])]
    private int $priceCents;

    #[ORM\Column(name: 'voucher_code', type: Types::STRING, length: 50, nullable: true)]
    private ?string $voucherCode = null;

    #[ORM\Column(name: 'discount_cents', type: Types::INTEGER, options: ['default' => 0])]
    private int $discountCents = 0;

    #[EncryptedField]
    #[ORM\Column(name: 'first_name', type: Types::TEXT, nullable: true)]
    private ?string $firstName;

    #[EncryptedField]
    #[ORM\Column(name: 'last_name', type: Types::TEXT, nullable: true)]
    private ?string $lastName;

    #[EncryptedField]
    #[ORM\Column(name: 'email', type: Types::TEXT, nullable: true)]
    private ?string $email;

    #[EncryptedField]
    #[ORM\Column(name: 'phone', type: Types::TEXT, nullable: true)]
    private ?string $phone;

    #[EncryptedField]
    #[ORM\Column(name: 'company', type: Types::TEXT, nullable: true)]
    private ?string $company;

    #[EncryptedField]
    #[ORM\Column(name: 'license_plate', type: Types::TEXT, nullable: true)]
    private ?string $licensePlate;

    #[EncryptedField]
    #[ORM\Column(name: 'internal_comment', type: Types::TEXT, nullable: true)]
    private ?string $internalComment;

    #[ORM\Column(name: 'plot_number', type: Types::STRING, length: 20, nullable: true)]
    private ?string $plotNumber;

    #[ORM\Column(name: 'license_plate_blind_index', type: Types::STRING, length: 64, nullable: true)]
    private ?string $licensePlateBlindIndex;

    #[ORM\Column(name: 'email_blind_index', type: Types::STRING, length: 64, nullable: true)]
    private ?string $emailBlindIndex;

    /** @var array<string, bool>|null */
    #[ORM\Column(name: 'agreements_json', type: Types::JSON, nullable: true)]
    private ?array $agreementsJson = null;

    #[ORM\Column(name: 'paid_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    #[ORM\Column(name: 'last_reminder_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastReminderAt = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    /**
     * @param array<string, bool>|null $agreementsJson
     */
    public function __construct(
        string $id,
        string $code,
        PermitLifecycleState $lifecycleState,
        PermitPaymentStatus $paymentStatus,
        string $templateKey,
        VehicleType $vehicleType,
        string $purpose,
        \DateTimeImmutable $validFrom,
        \DateTimeImmutable $validUntil,
        int $priceCents,
        ?string $firstName,
        ?string $lastName,
        ?string $email,
        ?string $phone,
        ?string $company,
        ?string $licensePlate,
        ?string $internalComment,
        ?string $plotNumber,
        ?string $licensePlateBlindIndex,
        ?string $emailBlindIndex,
        \DateTimeImmutable $now,
        ?string $voucherCode = null,
        int $discountCents = 0,
        ?array $agreementsJson = null,
    ) {
        $utcNow = $now->setTimezone(new \DateTimeZone('UTC'));
        $berlinTz = AppTimezone::default();

        $this->id = $id;
        $this->code = strtoupper(trim($code));
        $this->lifecycleState = $lifecycleState->value;
        $this->paymentStatus = $paymentStatus->value;
        $this->templateKey = $templateKey;
        $this->vehicleType = $vehicleType->value;
        $this->purpose = trim($purpose) !== '' ? trim($purpose) : 'Privat';
        $this->validFrom = new \DateTimeImmutable($validFrom->setTimezone($berlinTz)->format('Y-m-d').' 00:00:00', $berlinTz);
        $this->validUntil = new \DateTimeImmutable($validUntil->setTimezone($berlinTz)->format('Y-m-d').' 00:00:00', $berlinTz);
        $this->priceCents = $priceCents;
        $this->voucherCode = $voucherCode;
        $this->discountCents = $discountCents;
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->email = $email;
        $this->phone = $phone;
        $this->company = $company;
        $this->licensePlate = $licensePlate;
        $this->internalComment = $internalComment;
        $this->plotNumber = $plotNumber;
        $this->licensePlateBlindIndex = $licensePlateBlindIndex;
        $this->emailBlindIndex = $emailBlindIndex;
        $this->agreementsJson = $agreementsJson;
        $this->createdAt = $utcNow;
        $this->updatedAt = $utcNow;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getLifecycleState(): PermitLifecycleState
    {
        return PermitLifecycleState::from($this->lifecycleState);
    }

    public function getPaymentStatus(): PermitPaymentStatus
    {
        return PermitPaymentStatus::from($this->paymentStatus);
    }

    public function isSuspended(): bool
    {
        return $this->isSuspended;
    }

    public function getSuspensionReason(): ?string
    {
        return $this->suspensionReason;
    }

    public function isAnonymized(): bool
    {
        return $this->isAnonymized;
    }

    public function getAnonymizedAt(): ?\DateTimeImmutable
    {
        return $this->anonymizedAt;
    }

    public function getTemplateKey(): string
    {
        return $this->templateKey;
    }

    public function getVehicleType(): VehicleType
    {
        return VehicleType::from($this->vehicleType);
    }

    public function getPurpose(): string
    {
        return $this->purpose;
    }

    public function getValidFrom(): \DateTimeImmutable
    {
        return $this->validFrom;
    }

    public function getValidUntil(): \DateTimeImmutable
    {
        return $this->validUntil;
    }

    public function getPriceCents(): int
    {
        return $this->priceCents;
    }

    public function getVoucherCode(): ?string
    {
        return $this->voucherCode;
    }

    public function getDiscountCents(): int
    {
        return $this->discountCents;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function getFullName(): ?string
    {
        $parts = array_values(array_filter(
            [$this->firstName, $this->lastName],
            static fn (?string $part): bool => $part !== null && trim($part) !== '',
        ));

        return $parts === [] ? null : implode(' ', $parts);
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function getCompany(): ?string
    {
        return $this->company;
    }

    public function getLicensePlate(): ?string
    {
        return $this->licensePlate;
    }

    public function getInternalComment(): ?string
    {
        return $this->internalComment;
    }

    public function getPlotNumber(): ?string
    {
        return $this->plotNumber;
    }

    public function getLicensePlateBlindIndex(): ?string
    {
        return $this->licensePlateBlindIndex;
    }

    public function getEmailBlindIndex(): ?string
    {
        return $this->emailBlindIndex;
    }

    /**
     * @return array<string, bool>|null
     */
    public function getAgreementsJson(): ?array
    {
        return $this->agreementsJson;
    }

    public function getPaidAt(): ?\DateTimeImmutable
    {
        return $this->paidAt;
    }

    public function getLastReminderAt(): ?\DateTimeImmutable
    {
        return $this->lastReminderAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function suspend(?string $reason, \DateTimeImmutable $at): void
    {
        $this->isSuspended = true;
        $this->suspensionReason = $reason !== null && trim($reason) !== '' ? trim($reason) : null;
        $this->updatedAt = $at->setTimezone(new \DateTimeZone('UTC'));
    }

    public function unsuspend(\DateTimeImmutable $at): void
    {
        $this->isSuspended = false;
        $this->suspensionReason = null;
        $this->updatedAt = $at->setTimezone(new \DateTimeZone('UTC'));
    }

    public function markPaid(\DateTimeImmutable $at): void
    {
        $utcAt = $at->setTimezone(new \DateTimeZone('UTC'));
        $this->paymentStatus = PermitPaymentStatus::PAID->value;
        $this->paidAt = $utcAt;
        $this->updatedAt = $utcAt;
    }

    public function markUnpaid(\DateTimeImmutable $at): void
    {
        $utcAt = $at->setTimezone(new \DateTimeZone('UTC'));
        $this->paymentStatus = PermitPaymentStatus::UNPAID->value;
        $this->paidAt = null;
        $this->updatedAt = $utcAt;
    }

    public function waivePayment(\DateTimeImmutable $at): void
    {
        $utcAt = $at->setTimezone(new \DateTimeZone('UTC'));
        $this->paymentStatus = PermitPaymentStatus::WAIVED->value;
        $this->paidAt = null;
        $this->updatedAt = $utcAt;
    }

    public function cancel(\DateTimeImmutable $at): void
    {
        $this->lifecycleState = PermitLifecycleState::CANCELLED->value;
        $this->updatedAt = $at->setTimezone(new \DateTimeZone('UTC'));
    }

    public function archive(\DateTimeImmutable $at): void
    {
        $this->lifecycleState = PermitLifecycleState::ARCHIVED->value;
        $this->updatedAt = $at->setTimezone(new \DateTimeZone('UTC'));
    }

    public function recordReminderSent(\DateTimeImmutable $at): void
    {
        $utcAt = $at->setTimezone(new \DateTimeZone('UTC'));
        $this->lastReminderAt = $utcAt;
        $this->updatedAt = $utcAt;
    }

    public function updateContactAndVehicle(
        ?string $firstName,
        ?string $lastName,
        ?string $email,
        ?string $emailBlindIndex,
        ?string $phone,
        ?string $company,
        ?string $licensePlate,
        ?string $licensePlateBlindIndex,
        ?string $plotNumber,
        ?string $internalComment,
        \DateTimeImmutable $at,
    ): void {
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->email = $email;
        $this->emailBlindIndex = $emailBlindIndex;
        $this->phone = $phone;
        $this->company = $company;
        $this->licensePlate = $licensePlate;
        $this->licensePlateBlindIndex = $licensePlateBlindIndex;
        $this->plotNumber = $plotNumber;
        $this->internalComment = $internalComment;
        $this->updatedAt = $at->setTimezone(new \DateTimeZone('UTC'));
    }

    public function updateAdminDetails(
        string $templateKey,
        VehicleType $vehicleType,
        string $purpose,
        \DateTimeImmutable $validFrom,
        \DateTimeImmutable $validUntil,
        int $priceCents,
        ?string $firstName,
        ?string $lastName,
        ?string $email,
        ?string $emailBlindIndex,
        ?string $phone,
        ?string $company,
        ?string $licensePlate,
        ?string $licensePlateBlindIndex,
        ?string $plotNumber,
        ?string $internalComment,
        \DateTimeImmutable $at,
    ): void {
        $berlinTz = AppTimezone::default();

        $this->templateKey = $templateKey;
        $this->vehicleType = $vehicleType->value;
        $this->purpose = trim($purpose) !== '' ? trim($purpose) : 'Privat';
        $this->validFrom = new \DateTimeImmutable($validFrom->setTimezone($berlinTz)->format('Y-m-d').' 00:00:00', $berlinTz);
        $this->validUntil = new \DateTimeImmutable($validUntil->setTimezone($berlinTz)->format('Y-m-d').' 00:00:00', $berlinTz);
        $this->priceCents = $priceCents;
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->email = $email;
        $this->emailBlindIndex = $emailBlindIndex;
        $this->phone = $phone;
        $this->company = $company;
        $this->licensePlate = $licensePlate;
        $this->licensePlateBlindIndex = $licensePlateBlindIndex;
        $this->plotNumber = $plotNumber;
        $this->internalComment = $internalComment;
        $this->updatedAt = $at->setTimezone(new \DateTimeZone('UTC'));
    }

    /**
     * Irreversible GDPR anonymization: clears all encrypted PII, plot number, and blind indexes
     * using real NULL values (zero legacy magic placeholders).
     */
    public function applyAnonymization(\DateTimeImmutable $at): void
    {
        $utcAt = $at->setTimezone(new \DateTimeZone('UTC'));

        $this->isAnonymized = true;
        $this->anonymizedAt = $utcAt;
        $this->firstName = null;
        $this->lastName = null;
        $this->email = null;
        $this->phone = null;
        $this->company = null;
        $this->licensePlate = null;
        $this->internalComment = null;
        $this->suspensionReason = null;
        $this->plotNumber = null;
        $this->licensePlateBlindIndex = null;
        $this->emailBlindIndex = null;
        $this->updatedAt = $utcAt;
    }

    public function toCheckSnapshot(): PermitCheckSnapshot
    {
        return new PermitCheckSnapshot(
            code: PermitCode::fromString($this->code),
            lifecycleState: $this->getLifecycleState(),
            paymentStatus: $this->getPaymentStatus(),
            isSuspended: $this->isSuspended,
            suspensionReason: $this->suspensionReason,
            internalComment: $this->internalComment,
            templateKey: $this->templateKey,
            vehicleType: $this->getVehicleType(),
            validFrom: $this->validFrom,
            validUntil: $this->validUntil,
            plotNumber: $this->plotNumber,
            licensePlateDisplay: $this->licensePlate,
            applicantFullName: $this->getFullName(),
            company: $this->company,
            email: $this->email,
        );
    }
}
