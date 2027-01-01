<?php

declare(strict_types=1);

namespace App\Permit\Domain;

use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Domain\MoneyCents;
use App\SharedKernel\Domain\PermitCode;
use App\SharedKernel\Domain\Time\AppTimezone;

final readonly class PermitFinancialCalculator
{
    public const int SEPA_MAX_REFERENCE_LENGTH = 140;

    private PermitPricingConfig $config;

    public function __construct(
        private ClockInterface $clock,
        ?PermitPricingConfig $config = null,
    ) {
        $this->config = $config ?? PermitPricingConfig::defaults();
    }

    public function basePrice(PermitTemplate $template, VehicleType $vehicleType): MoneyCents
    {
        return $template->priceFor($vehicleType);
    }

    public function applyDiscount(MoneyCents $basePrice, MoneyCents $discount): MoneyCents
    {
        if ($discount->cents() >= $basePrice->cents()) {
            return MoneyCents::zero();
        }

        return $basePrice->subtract($discount);
    }

    public function applyPercentDiscount(MoneyCents $basePrice, int $percent): MoneyCents
    {
        return $basePrice->applyPercentDiscount($percent);
    }

    public function initialPaymentStatus(MoneyCents $finalPrice): PermitPaymentStatus
    {
        return $finalPrice->isZero() ? PermitPaymentStatus::FREE : PermitPaymentStatus::UNPAID;
    }

    public function calculateDueDate(\DateTimeImmutable $createdAt, \DateTimeImmutable $validFrom): \DateTimeImmutable
    {
        $tz = AppTimezone::default();

        $fallbackDue = $createdAt
            ->setTimezone($tz)
            ->setTime(23, 59, 59)
            ->modify(sprintf('+%d days', $this->config->paymentDueDays));

        $dynamicDue = $validFrom
            ->setTimezone($tz)
            ->setTime(23, 59, 59)
            ->modify(sprintf('-%d days', $this->config->paymentDueDaysBeforeValidity));

        return $fallbackDue >= $dynamicDue ? $fallbackDue : $dynamicDue;
    }

    public function overdueLevel(
        PermitPaymentStatus $paymentStatus,
        \DateTimeImmutable $dueDate,
        ?\DateTimeImmutable $now = null,
    ): int {
        if ($paymentStatus->isSettled()) {
            return 0;
        }

        $tz = AppTimezone::default();
        $current = ($now ?? $this->clock->now())->setTimezone($tz);
        $dueLocal = $dueDate->setTimezone($tz);

        if ($current <= $dueLocal) {
            return 0;
        }

        $notifyCutoff = $dueLocal->modify(sprintf('+%d days', $this->config->paymentDueNotifyDays));
        if ($current <= $notifyCutoff) {
            return 1;
        }

        return 2;
    }

    public function canSendReminder(
        PermitPaymentStatus $paymentStatus,
        ?\DateTimeImmutable $lastReminderAt,
        ?\DateTimeImmutable $now = null,
    ): bool {
        if ($paymentStatus->isSettled()) {
            return false;
        }

        if ($lastReminderAt === null) {
            return true;
        }

        $tz = AppTimezone::default();
        $current = ($now ?? $this->clock->now())->setTimezone($tz);
        $cooldownUntil = $lastReminderAt
            ->setTimezone($tz)
            ->modify(sprintf('+%d days', $this->config->reminderCooldownDays));

        return $current >= $cooldownUntil;
    }

    public function formatWireTransferReference(
        PermitCode $code,
        string $lastName,
        string $firstName = '',
    ): string {
        $segments = explode('-', $code->value());
        $shortCode = $segments[array_key_last($segments)];

        $safeLastName = self::sanitizeSepaToken($lastName);
        $safeFirstName = self::sanitizeSepaToken($firstName);

        $rendered = str_replace(
            ['{{code}}', '{{nachname}}', '{{vorname}}'],
            [$shortCode, $safeLastName, $safeFirstName],
            $this->config->usagePattern,
        );

        $normalized = (string) preg_replace('/\s+/', ' ', $rendered);
        $normalized = (string) preg_replace('/-{2,}/', '-', $normalized);
        $normalized = trim($normalized, " -\t\n\r\0\x0B");

        if (strlen($normalized) > self::SEPA_MAX_REFERENCE_LENGTH) {
            $normalized = rtrim(substr($normalized, 0, self::SEPA_MAX_REFERENCE_LENGTH), ' -');
        }

        return $normalized;
    }

    private static function sanitizeSepaToken(string $raw): string
    {
        $transliterated = strtr(trim($raw), [
            "\u{00C4}" => 'Ae',
            "\u{00D6}" => 'Oe',
            "\u{00DC}" => 'Ue',
            "\u{00E4}" => 'ae',
            "\u{00F6}" => 'oe',
            "\u{00FC}" => 'ue',
            "\u{00DF}" => 'ss',
        ]);

        $filtered = (string) preg_replace('/[^A-Za-z0-9 .:\/-]/', '', $transliterated);
        $collapsed = (string) preg_replace('/\s+/', ' ', $filtered);

        return trim($collapsed, ' -');
    }
}
