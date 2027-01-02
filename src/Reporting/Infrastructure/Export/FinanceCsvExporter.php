<?php

declare(strict_types=1);

namespace App\Reporting\Infrastructure\Export;

use App\Contracts\Finance\FinancePermitRecordDto;
use App\Contracts\Reporting\FinanceCsvExporterInterface;
use App\Reporting\Domain\CsvFormulaSanitizer;
use App\Reporting\Domain\EmailMasker;
use App\SharedKernel\Domain\Time\AppTimezone;

final readonly class FinanceCsvExporter implements FinanceCsvExporterInterface
{
    private const string UTF8_BOM = "\xEF\xBB\xBF";

    public function __construct(
        private CsvFormulaSanitizer $formulaSanitizer,
    ) {
    }

    /**
     * @param list<FinancePermitRecordDto> $records
     */
    public function export(array $records, int $year, string $scope, bool $canViewEmails): string
    {
        $normalizedScope = $this->normalizeScope($scope);
        $berlinTz = AppTimezone::default();

        $handle = fopen('php://temp', 'r+b');
        if ($handle === false) {
            throw new \RuntimeException('Failed to open temporary CSV buffer.');
        }

        try {
            fwrite($handle, self::UTF8_BOM);

            $headers = [
                'Code',
                'Belegdatum',
                'Zahlungsstatus',
                'Status',
                'Betrag (EUR)',
                'Rabatt (EUR)',
                'Gutschein',
                'Vorlage',
                'Fahrzeugtyp',
                'Parzelle',
                'Kennzeichen',
                'Antragsteller',
                'E-Mail',
                'Verwendungszweck',
                'Gueltig von',
                'Gueltig bis',
                'Faellig am',
                'Mahnstufe',
                'Bezahlt am',
                'Erstellt am',
            ];
            fputcsv($handle, $this->formulaSanitizer->sanitizeRow($headers), ';', '"', '');

            foreach ($records as $record) {
                $bookingDate = match ($normalizedScope) {
                    self::SCOPE_PAID => $record->paidAt ?? $record->createdAt,
                    self::SCOPE_UNPAID => $record->createdAt,
                    default => $record->paidAt ?? $record->createdAt,
                };

                if ($record->isAnonymized) {
                    $applicantName = 'Anonymisiert';
                    $emailCell = 'Anonymisiert';
                } else {
                    $applicantName = $record->applicantName ?? '-';
                    $emailCell = $canViewEmails
                        ? ($record->applicantEmail ?? '-')
                        : EmailMasker::mask($record->applicantEmail);
                }

                $row = [
                    $record->code,
                    $bookingDate->setTimezone($berlinTz)->format('d.m.Y'),
                    $this->paymentStatusLabel($record->paymentStatus),
                    $this->lifecycleStateLabel($record->lifecycleState),
                    $this->formatDecimalEuro($record->priceCents),
                    $this->formatDecimalEuro($record->discountCents),
                    $record->voucherCode ?? '',
                    $record->templateLabel,
                    $record->vehicleTypeLabel,
                    $record->plotNumberDisplay,
                    $record->licensePlateDisplay,
                    $applicantName,
                    $emailCell,
                    $record->sepaReference,
                    $record->validFrom->setTimezone($berlinTz)->format('d.m.Y'),
                    $record->validUntil->setTimezone($berlinTz)->format('d.m.Y'),
                    $record->dueDate->setTimezone($berlinTz)->format('d.m.Y'),
                    (string) $record->overdueLevel,
                    $record->paidAt !== null ? $record->paidAt->setTimezone($berlinTz)->format('d.m.Y') : '',
                    $record->createdAt->setTimezone($berlinTz)->format('d.m.Y'),
                ];

                fputcsv($handle, $this->formulaSanitizer->sanitizeRow($row), ';', '"', '');
            }

            rewind($handle);
            $content = stream_get_contents($handle);

            return is_string($content) ? $content : self::UTF8_BOM;
        } finally {
            fclose($handle);
        }
    }

    public function buildFilename(int $year, string $scope): string
    {
        return sprintf('kga-finanzen-%04d-%s.csv', $year, $this->normalizeScope($scope));
    }

    private function normalizeScope(string $scope): string
    {
        $normalized = strtolower(trim($scope));

        return in_array($normalized, self::ALLOWED_SCOPES, true) ? $normalized : self::SCOPE_PAID;
    }

    private function formatDecimalEuro(int $cents): string
    {
        $safeCents = max(0, $cents);

        return sprintf('%d,%02d', intdiv($safeCents, 100), $safeCents % 100);
    }

    private function paymentStatusLabel(string $status): string
    {
        return match ($status) {
            'paid' => 'Bezahlt',
            'unpaid' => 'Offen',
            'free' => 'Kostenfrei',
            'waived' => 'Erlassen',
            default => $status,
        };
    }

    private function lifecycleStateLabel(string $state): string
    {
        return match ($state) {
            'active' => 'Aktiv',
            'archived' => 'Archiviert',
            'cancelled' => 'Storniert',
            default => $state,
        };
    }
}
