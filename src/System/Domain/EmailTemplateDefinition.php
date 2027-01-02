<?php

declare(strict_types=1);

namespace App\System\Domain;

final readonly class EmailTemplateDefinition
{
    /**
     * @param list<EmailTemplatePlaceholder> $placeholders
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $description,
        public string $defaultSubject,
        public string $defaultBody,
        public array $placeholders,
    ) {
    }

    /**
     * @return list<string>
     */
    public function allowedPlaceholderNames(): array
    {
        $names = [];
        foreach ($this->placeholders as $placeholder) {
            $names[] = $placeholder->name;
        }

        return $names;
    }

    /**
     * @return array<string, string>
     */
    public function sampleValues(): array
    {
        $values = [];
        foreach ($this->placeholders as $placeholder) {
            $values[$placeholder->name] = $placeholder->sampleValue;
        }

        return $values;
    }
}
