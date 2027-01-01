<?php

declare(strict_types=1);

namespace App\Permit\Domain;

use App\SharedKernel\Domain\MoneyCents;

final readonly class PermitTemplateCatalog
{
    /** @var array<string, PermitTemplate> */
    private array $templates;

    /**
     * @param list<PermitTemplate>|null $templates
     */
    public function __construct(?array $templates = null)
    {
        $items = $templates ?? self::defaultTemplates();
        $indexed = [];
        foreach ($items as $template) {
            $indexed[$template->key] = $template;
        }
        $this->templates = $indexed;
    }

    /**
     * @return list<PermitTemplate>
     */
    public function all(): array
    {
        return array_values($this->templates);
    }

    /**
     * @return list<PermitTemplate>
     */
    public function publicTemplates(): array
    {
        return array_values(array_filter(
            $this->templates,
            static fn (PermitTemplate $template): bool => $template->isPublic,
        ));
    }

    public function has(string $key): bool
    {
        return isset($this->templates[$key]);
    }

    public function get(string $key): PermitTemplate
    {
        if (!isset($this->templates[$key])) {
            throw new PermitDomainException(sprintf('Unknown permit template "%s".', $key));
        }

        return $this->templates[$key];
    }

    public function computeEndDate(
        string $templateKey,
        \DateTimeImmutable $validFrom,
        ?\DateTimeImmutable $customValidUntil = null,
    ): \DateTimeImmutable {
        return $this->get($templateKey)->computeEndDate($validFrom, $customValidUntil);
    }

    /**
     * @return list<PermitTemplate>
     */
    private static function defaultTemplates(): array
    {
        return [
            self::make('std_7', PermitTemplateType::STANDARD, 'Ausnahmegenehmigung 7 Tage', 7, 300, 1000, 300, true),
            self::make('std_14', PermitTemplateType::STANDARD, 'Ausnahmegenehmigung 14 Tage', 14, 500, 1500, 500, false),
            self::make('std_30', PermitTemplateType::STANDARD, 'Ausnahmegenehmigung 1 Monat', 30, 1000, 2500, 1000, false),
            self::make('perm_3', PermitTemplateType::PERMANENT, 'Dauereinfahrgenehmigung (1 Quartal)', 90, 2000, 5000, 2000, false),
            self::make('perm_6', PermitTemplateType::PERMANENT, 'Dauereinfahrgenehmigung (2 Quartale)', 180, 3500, 8000, 3500, false),
            self::make('perm_9', PermitTemplateType::PERMANENT, 'Dauereinfahrgenehmigung (3 Quartale)', 270, 6000, 15000, 6000, false),
            self::make('perm_12', PermitTemplateType::PERMANENT, 'Dauereinfahrgenehmigung (Gesamtjahr)', 365, 6000, 15000, 6000, false),
            self::make('custom_std', PermitTemplateType::STANDARD, 'Spezialzeitraum (Standard)', null, 0, 0, 0, false),
            self::make('custom_perm', PermitTemplateType::PERMANENT, 'Spezialzeitraum (Dauereinfahrt)', null, 0, 0, 0, false),
            self::make('std_klause', PermitTemplateType::STANDARD, 'Ausnahmegenehmigung Klause', null, 0, 0, 0, false),
        ];
    }

    private static function make(
        string $key,
        PermitTemplateType $type,
        string $label,
        ?int $fixedDays,
        int $pkwCents,
        int $lkwCents,
        int $sharingCents,
        bool $isPublic,
    ): PermitTemplate {
        return new PermitTemplate(
            key: $key,
            type: $type,
            label: $label,
            fixedDays: $fixedDays,
            pricesByVehicleType: [
                VehicleType::PKW->value => MoneyCents::fromCents($pkwCents),
                VehicleType::LKW->value => MoneyCents::fromCents($lkwCents),
                VehicleType::SHARING->value => MoneyCents::fromCents($sharingCents),
            ],
            isPublic: $isPublic,
        );
    }
}
