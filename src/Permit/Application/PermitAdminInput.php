<?php

declare(strict_types=1);

namespace App\Permit\Application;

final readonly class PermitAdminInput
{
    public function __construct(
        public string $templateKey,
        public string $vehicleType,
        public string $purpose,
        public string $validFrom,
        public string $validUntil,
        public string $plotNumber,
        public string $licensePlate,
        public string $company,
        public string $firstName,
        public string $lastName,
        public string $email,
        public string $phone,
        public string $internalComment,
        public string $priceEuro = '',
        public string $initialPaymentStatus = 'auto',
    ) {
    }
}
