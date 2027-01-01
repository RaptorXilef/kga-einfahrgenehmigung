<?php

declare(strict_types=1);

namespace App\Tests\Unit\Permit\Domain;

use App\Permit\Domain\PermitDomainException;
use App\Permit\Domain\PermitTemplate;
use App\Permit\Domain\PermitTemplateCatalog;
use App\Permit\Domain\PermitTemplateType;
use App\Permit\Domain\VehicleType;
use App\SharedKernel\Domain\MoneyCents;
use App\SharedKernel\Domain\Time\AppTimezone;
use PHPUnit\Framework\TestCase;

final class PermitTemplateCatalogTest extends TestCase
{
    public function testCatalogContainsAllTenTemplatesWithExactPricesAndPublicFlag(): void
    {
        $catalog = new PermitTemplateCatalog();

        $all = $catalog->all();
        self::assertCount(10, $all);
        self::assertSame('std_7', $all[0]->key);
        self::assertTrue($catalog->has('std_7'));
        self::assertTrue($catalog->has('std_klause'));
        self::assertFalse($catalog->has('non_existent'));

        $publicTemplates = $catalog->publicTemplates();
        self::assertCount(1, $publicTemplates);
        self::assertSame('std_7', $publicTemplates[0]->key);

        $expected = [
            'std_7' => [PermitTemplateType::STANDARD, 7, 300, 1000, 300, true],
            'std_14' => [PermitTemplateType::STANDARD, 14, 500, 1500, 500, false],
            'std_30' => [PermitTemplateType::STANDARD, 30, 1000, 2500, 1000, false],
            'perm_3' => [PermitTemplateType::PERMANENT, 90, 2000, 5000, 2000, false],
            'perm_6' => [PermitTemplateType::PERMANENT, 180, 3500, 8000, 3500, false],
            'perm_9' => [PermitTemplateType::PERMANENT, 270, 6000, 15000, 6000, false],
            'perm_12' => [PermitTemplateType::PERMANENT, 365, 6000, 15000, 6000, false],
            'custom_std' => [PermitTemplateType::STANDARD, null, 0, 0, 0, false],
            'custom_perm' => [PermitTemplateType::PERMANENT, null, 0, 0, 0, false],
            'std_klause' => [PermitTemplateType::STANDARD, null, 0, 0, 0, false],
        ];

        foreach ($expected as $key => [$type, $days, $pkw, $lkw, $sharing, $isPublic]) {
            $tpl = $catalog->get($key);
            self::assertSame($type, $tpl->type);
            self::assertSame($days, $tpl->fixedDays);
            self::assertSame($days === null, $tpl->isCustomDuration());
            self::assertSame($type === PermitTemplateType::PERMANENT, $tpl->isPermanent());
            self::assertSame($pkw, $tpl->priceFor(VehicleType::PKW)->cents());
            self::assertSame($lkw, $tpl->priceFor(VehicleType::LKW)->cents());
            self::assertSame($sharing, $tpl->priceFor(VehicleType::SHARING)->cents());
            self::assertSame($isPublic, $tpl->isPublic);
            self::assertNotSame('', $tpl->label);
            self::assertNotSame('', $tpl->type->label());
        }
    }

    public function testInclusiveEndDateCalculationRespectsBerlinTimezoneAcrossDst(): void
    {
        $catalog = new PermitTemplateCatalog();
        $tz = AppTimezone::default();

        // 7 days starting 2027-04-01 -> inclusive end is 2027-04-07 00:00:00 Europe/Berlin
        $end7 = $catalog->computeEndDate('std_7', new \DateTimeImmutable('2027-04-01 14:30:00', $tz));
        self::assertSame('2027-04-07', $end7->format('Y-m-d'));
        self::assertSame('00:00:00', $end7->format('H:i:s'));
        self::assertSame('Europe/Berlin', $end7->getTimezone()->getName());

        // Crosses DST spring-forward (2027-03-28): 14 days from 2027-03-25 -> 2027-04-07
        $end14 = $catalog->computeEndDate('std_14', new \DateTimeImmutable('2027-03-25 00:00:00', $tz));
        self::assertSame('2027-04-07', $end14->format('Y-m-d'));
        self::assertSame('00:00:00', $end14->format('H:i:s'));

        // Custom template accepts explicit end date (including same-day 1-day permit)
        $customEnd = $catalog->computeEndDate(
            'custom_std',
            new \DateTimeImmutable('2027-05-10 08:00:00', $tz),
            new \DateTimeImmutable('2027-05-10 22:00:00', $tz),
        );
        self::assertSame('2027-05-10', $customEnd->format('Y-m-d'));
        self::assertSame('00:00:00', $customEnd->format('H:i:s'));
    }

    public function testUnknownTemplateThrows(): void
    {
        $catalog = new PermitTemplateCatalog();

        $this->expectException(PermitDomainException::class);
        $catalog->get('unknown_tpl');
    }

    public function testCustomTemplateWithoutEndDateThrows(): void
    {
        $catalog = new PermitTemplateCatalog();

        $this->expectException(PermitDomainException::class);
        $catalog->computeEndDate('custom_std', new \DateTimeImmutable('2027-05-10'));
    }

    public function testCustomTemplateWithEndDateBeforeStartThrows(): void
    {
        $catalog = new PermitTemplateCatalog();

        $this->expectException(PermitDomainException::class);
        $catalog->computeEndDate(
            'custom_perm',
            new \DateTimeImmutable('2027-05-10'),
            new \DateTimeImmutable('2027-05-09'),
        );
    }

    public function testTemplateValidationRejectsInvalidKeyFixedDaysOrMissingPrice(): void
    {
        $prices = [
            VehicleType::PKW->value => MoneyCents::fromCents(100),
            VehicleType::LKW->value => MoneyCents::fromCents(200),
            VehicleType::SHARING->value => MoneyCents::fromCents(100),
        ];

        // One-day fixed template is valid and computes same-day inclusive end date (+0 days)
        $oneDayTemplate = new PermitTemplate('std_1', PermitTemplateType::STANDARD, '1 Tag', 1, $prices, true);
        $customCatalog = new PermitTemplateCatalog([$oneDayTemplate]);
        self::assertCount(1, $customCatalog->all());
        self::assertSame(
            '2027-06-15',
            $customCatalog->computeEndDate('std_1', new \DateTimeImmutable('2027-06-15 10:00:00', AppTimezone::default()))->format('Y-m-d'),
        );

        try {
            new PermitTemplate('  ', PermitTemplateType::STANDARD, 'Bad', 7, $prices, false);
            self::fail('Expected PermitDomainException for empty key.');
        } catch (PermitDomainException $e) {
            self::assertStringContainsString('empty', $e->getMessage());
        }

        try {
            new PermitTemplate('bad_days', PermitTemplateType::STANDARD, 'Bad', 0, $prices, false);
            self::fail('Expected PermitDomainException for zero fixed days.');
        } catch (PermitDomainException $e) {
            self::assertStringContainsString('at least 1', $e->getMessage());
        }

        try {
            new PermitTemplate('missing_price', PermitTemplateType::STANDARD, 'Bad', 7, [
                VehicleType::PKW->value => MoneyCents::fromCents(100),
            ], false);
            self::fail('Expected PermitDomainException for missing vehicle price.');
        } catch (PermitDomainException $e) {
            self::assertStringContainsString('missing price', $e->getMessage());
        }
    }

    public function testVehicleTypeHelpers(): void
    {
        self::assertTrue(VehicleType::PKW->requiresLicensePlate());
        self::assertFalse(VehicleType::PKW->showsCompany());
        self::assertSame('Privat PKW', VehicleType::PKW->label());

        self::assertFalse(VehicleType::LKW->requiresLicensePlate());
        self::assertTrue(VehicleType::LKW->showsCompany());
        self::assertSame('Lieferant / Firma / LKW', VehicleType::LKW->label());

        self::assertFalse(VehicleType::SHARING->requiresLicensePlate());
        self::assertTrue(VehicleType::SHARING->showsCompany());
        self::assertSame('Privat (Leihfahrzeug/Car-Sharing)', VehicleType::SHARING->label());
    }
}
