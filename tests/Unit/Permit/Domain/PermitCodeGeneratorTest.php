<?php

declare(strict_types=1);

namespace App\Tests\Unit\Permit\Domain;

use App\Permit\Domain\PermitCodeGenerator;
use App\Permit\Domain\PermitDomainException;
use App\Permit\Domain\VehicleType;
use App\SharedKernel\Domain\LicensePlate;
use App\SharedKernel\Domain\PlotNumber;
use PHPUnit\Framework\TestCase;

final class PermitCodeGeneratorTest extends TestCase
{
    public function testGeneratesShortUnambiguousEightCharCodeWithoutConfusableCharacters(): void
    {
        $generator = new PermitCodeGenerator();

        $codes = [];
        for ($i = 0; $i < 40; ++$i) {
            $code = $generator->generate()->value();
            self::assertMatchesRegularExpression('/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{8}$/', $code);
            self::assertDoesNotMatchRegularExpression('/[01IO]/', $code);
            $codes[$code] = true;
        }

        // High entropy guarantees uniqueness across 40 generated codes
        self::assertGreaterThan(35, count($codes));
    }

    public function testGeneratesPrefixedShortCodeAndLongLegacyCompatibleCode(): void
    {
        $prefixed = new PermitCodeGenerator(prefix: '  kga  ', useLongCode: false);
        // Even with plotNumber and vehicleType provided, useLongCode=false MUST produce short code
        self::assertMatchesRegularExpression(
            '/^KGA-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{8}$/',
            $prefixed->generate(PlotNumber::fromInt(42), LicensePlate::fromString('B-AB 123'), VehicleType::PKW)->value(),
        );

        $longGenerator = new PermitCodeGenerator(prefix: 'zm', useLongCode: true);
        // Missing plotNumber or vehicleType MUST fall back to short code
        self::assertMatchesRegularExpression(
            '/^ZM-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{8}$/',
            $longGenerator->generate(null, null, VehicleType::PKW)->value(),
        );
        self::assertMatchesRegularExpression(
            '/^ZM-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{8}$/',
            $longGenerator->generate(PlotNumber::fromInt(42), null, null)->value(),
        );
        $withPlate = $longGenerator->generate(
            PlotNumber::fromInt(42),
            LicensePlate::fromString('B-AB 123'),
            VehicleType::PKW,
        );
        self::assertMatchesRegularExpression('/^ZM-0042-BAB123-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{8}$/', $withPlate->value());

        // Without plate (LKW/Sharing) uses vehicle type instead of legacy 'XXX-XX 9999' placeholder
        $withoutPlate = $longGenerator->generate(
            PlotNumber::fromInt(7),
            null,
            VehicleType::SHARING,
        );
        self::assertMatchesRegularExpression('/^ZM-0007-SHARING-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{8}$/', $withoutPlate->value());

        // Long mode with empty prefix defaults to 'ZM'
        $defaultLong = new PermitCodeGenerator(prefix: '', useLongCode: true);
        $defaultLongCode = $defaultLong->generate(PlotNumber::fromInt(5), null, VehicleType::LKW);
        self::assertMatchesRegularExpression('/^ZM-0005-LKW-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{8}$/', $defaultLongCode->value());
    }

    public function testRejectsInvalidPrefix(): void
    {
        try {
            new PermitCodeGenerator(prefix: 'BAD-PREFIX!');
            self::fail('Expected PermitDomainException for invalid prefix.');
        } catch (PermitDomainException $e) {
            self::assertStringContainsString('alphanumeric', $e->getMessage());
        }

        $this->expectException(PermitDomainException::class);
        new PermitCodeGenerator(prefix: '!ABC');
    }
}
