<?php

declare(strict_types=1);

namespace App\Permit\Application;

use App\Contracts\Reporting\PermitPdfDataDto;
use App\Permit\Domain\OpeningHoursAndHolidayResolver;
use App\Permit\Domain\PermitTemplateCatalog;
use App\Permit\Infrastructure\Persistence\Entity\PermitEntity;
use App\SharedKernel\Domain\MoneyCents;
use App\SharedKernel\Domain\Time\AppTimezone;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class PermitPdfDataBuilder
{
    /** @var list<string> */
    private const array DEFAULT_BARRIER_ROUTES = [
        'Haupteinfahrt / Vereinshaus (Zufahrt ueber Hauptweg)',
        'Nordzufahrt (nur fuer berechtigte Parzellen und Lieferfahrzeuge)',
        'Suedzufahrt (Schranke nach Freigabe / Schluesselausgabe)',
        'Westzufahrt (Be- und Entladezone, kein Dauerparken)',
    ];

    public function __construct(
        private PermitTemplateCatalog $templateCatalog,
        private OpeningHoursAndHolidayResolver $openingHoursResolver,
        private OpeningHoursDisplayFormatter $openingHoursFormatter,
        #[Autowire(param: 'app.association_name')]
        private string $associationName,
        #[Autowire(param: 'app.calendar_url')]
        private string $calendarUrl = '',
    ) {
    }

    public function build(PermitEntity $permit, string $baseUrl): PermitPdfDataDto
    {
        $normalizedBaseUrl = rtrim(trim($baseUrl), '/');
        $checkUrl = sprintf('%s/check?code=%s', $normalizedBaseUrl, rawurlencode($permit->getCode()));

        $template = $this->templateCatalog->has($permit->getTemplateKey())
            ? $this->templateCatalog->get($permit->getTemplateKey())
            : null;

        $templateLabel = $template->label ?? $permit->getTemplateKey();
        $isPermanent = $template !== null && $template->isPermanent();

        $berlinTz = AppTimezone::default();
        $validFromLocal = $permit->getValidFrom()->setTimezone($berlinTz);
        $validUntilLocal = $permit->getValidUntil()->setTimezone($berlinTz);
        $issuedAtLocal = $permit->getCreatedAt()->setTimezone($berlinTz);

        $blocks = $this->openingHoursResolver->openingHoursForDateRange($validFromLocal, $validUntilLocal);
        $holidays = $this->openingHoursResolver->holidaysInRange($validFromLocal, $validUntilLocal);

        $plotDisplay = $permit->isAnonymized()
            ? 'Anonymisiert'
            : ($permit->getPlotNumber() ?? '---');

        $plateDisplay = $permit->isAnonymized()
            ? 'Anonymisiert'
            : ($permit->getLicensePlate() ?? 'Ohne festes Kennzeichen');

        $applicantName = $permit->isAnonymized()
            ? 'Anonymisiert'
            : ($permit->getFullName() ?? 'Unbekannt');

        $priceFormatted = MoneyCents::fromCents($permit->getPriceCents())->toEuroFormatted();

        return new PermitPdfDataDto(
            permitCode: $permit->getCode(),
            checkUrl: $checkUrl,
            templateLabel: $templateLabel,
            vehicleTypeLabel: $permit->getVehicleType()->label(),
            validFrom: $validFromLocal->format('d.m.Y'),
            validUntil: $validUntilLocal->format('d.m.Y'),
            plotNumberDisplay: $plotDisplay,
            licensePlateDisplay: $plateDisplay,
            applicantName: $applicantName,
            company: $permit->isAnonymized() ? null : $permit->getCompany(),
            priceFormatted: $priceFormatted,
            paymentStatusLabel: $permit->getPaymentStatus()->label(),
            openingHoursSummary: $this->openingHoursFormatter->formatBlocks($blocks),
            issuedAt: $issuedAtLocal->format('d.m.Y H:i'),
            isAnonymized: $permit->isAnonymized(),
            isPermanent: $isPermanent,
            quarters: $isPermanent ? $this->computeQuarters($validFromLocal, $validUntilLocal) : [],
            purpose: $permit->getPurpose(),
            holidays: $this->openingHoursFormatter->formatHolidays($holidays),
            associationName: $this->associationName,
            baseUrl: $normalizedBaseUrl,
            calendarUrl: trim($this->calendarUrl),
            barrierRoutes: self::DEFAULT_BARRIER_ROUTES,
            accentColorHex: $isPermanent ? '#2b5b84' : '#2f7a5a',
        );
    }

    /**
     * @return list<int>
     */
    private function computeQuarters(\DateTimeImmutable $from, \DateTimeImmutable $until): array
    {
        if ($until < $from) {
            return [];
        }

        $quarters = [];
        $cursor = $from->setDate((int) $from->format('Y'), (int) $from->format('n'), 1);
        $endMonth = $until->setDate((int) $until->format('Y'), (int) $until->format('n'), 1);

        while ($cursor <= $endMonth) {
            $month = (int) $cursor->format('n');
            $quarter = (int) ceil($month / 3);
            $quarters[$quarter] = true;
            if (count($quarters) === 4) {
                break;
            }
            $cursor = $cursor->modify('+1 month');
        }

        $result = array_keys($quarters);
        sort($result);

        return $result;
    }
}
