<?php

declare(strict_types=1);

namespace App\Permit\Application;

use App\Permit\Domain\PermitCheckResult;
use App\Permit\Infrastructure\Persistence\Entity\PermitEntity;

final readonly class PermitLookupMatch
{
    public function __construct(
        public PermitEntity $permit,
        public PermitCheckResult $checkResult,
        public string $templateLabel,
        public string $licensePlateDisplay,
        public bool $hasFixedLicensePlate,
    ) {
    }
}
