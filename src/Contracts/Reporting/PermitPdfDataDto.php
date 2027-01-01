<?php

declare(strict_types=1);

namespace App\Contracts\Reporting;

final readonly class PermitPdfDataDto
{
    /**
     * @param list<string> $openingHoursSummary
     * @param list<int>    $quarters
     * @param list<string> $holidays
     * @param list<string> $barrierRoutes
     */
    public function __construct(
        public string $permitCode,
        public string $checkUrl,
        public string $templateLabel,
        public string $vehicleTypeLabel,
        public string $validFrom,
        public string $validUntil,
        public string $plotNumberDisplay,
        public string $licensePlateDisplay,
        public string $applicantName,
        public ?string $company,
        public string $priceFormatted,
        public string $paymentStatusLabel,
        public array $openingHoursSummary,
        public string $issuedAt,
        public bool $isAnonymized,
        public bool $isPermanent = false,
        public array $quarters = [],
        public string $purpose = 'Privat',
        public array $holidays = [],
        public string $associationName = 'KGA e.V.',
        public string $baseUrl = '',
        public string $calendarUrl = '',
        public array $barrierRoutes = [],
        public string $accentColorHex = '#2f7a5a',
    ) {
    }
}
