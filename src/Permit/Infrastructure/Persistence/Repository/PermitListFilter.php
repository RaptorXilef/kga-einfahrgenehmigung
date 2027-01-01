<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Persistence\Repository;

use App\Permit\Domain\PermitLifecycleState;
use App\Permit\Domain\PermitPaymentStatus;
use App\Permit\Domain\VehicleType;

final readonly class PermitListFilter
{
    /**
     * @param list<string> $licensePlateBlindIndexes
     */
    public function __construct(
        public ?PermitLifecycleState $lifecycleState = null,
        public ?PermitPaymentStatus $paymentStatus = null,
        public ?VehicleType $vehicleType = null,
        public ?bool $isSuspended = null,
        public ?bool $isAnonymized = null,
        public ?string $plotNumber = null,
        public ?string $code = null,
        public array $licensePlateBlindIndexes = [],
        public int $page = 1,
        public int $perPage = 25,
    ) {
    }
}
