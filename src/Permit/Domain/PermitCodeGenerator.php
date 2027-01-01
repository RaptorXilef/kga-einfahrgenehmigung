<?php

declare(strict_types=1);

namespace App\Permit\Domain;

use App\SharedKernel\Domain\LicensePlate;
use App\SharedKernel\Domain\PermitCode;
use App\SharedKernel\Domain\PlotNumber;

final readonly class PermitCodeGenerator
{
    public const string ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    public const int RANDOM_LENGTH = 8;

    private string $normalizedPrefix;

    public function __construct(
        string $prefix = '',
        private bool $useLongCode = false,
    ) {
        $trimmed = strtoupper(trim($prefix));
        if ($trimmed !== '' && preg_match('/^[A-Z0-9]{1,10}$/', $trimmed) !== 1) {
            throw new PermitDomainException('Permit code prefix must contain 1 to 10 alphanumeric characters.');
        }

        $this->normalizedPrefix = $trimmed;
    }

    public function generate(
        ?PlotNumber $plotNumber = null,
        ?LicensePlate $licensePlate = null,
        ?VehicleType $vehicleType = null,
    ): PermitCode {
        $randomSegment = $this->randomSegment();

        if ($this->useLongCode && $plotNumber !== null && $vehicleType !== null) {
            $effectivePrefix = $this->normalizedPrefix !== '' ? $this->normalizedPrefix : 'ZM';
            $plateOrType = $licensePlate?->toNormalized() ?? strtoupper($vehicleType->value);

            return PermitCode::fromString(sprintf(
                '%s-%s-%s-%s',
                $effectivePrefix,
                $plotNumber->toLegacyPadded4(),
                $plateOrType,
                $randomSegment,
            ));
        }

        if ($this->normalizedPrefix !== '') {
            return PermitCode::fromString(sprintf('%s-%s', $this->normalizedPrefix, $randomSegment));
        }

        return PermitCode::fromString($randomSegment);
    }

    private function randomSegment(): string
    {
        $maxIndex = strlen(self::ALPHABET) - 1;
        $buffer = '';
        for ($i = 0; $i < self::RANDOM_LENGTH; ++$i) {
            $buffer .= self::ALPHABET[random_int(0, $maxIndex)];
        }

        return $buffer;
    }
}
