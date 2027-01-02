<?php

declare(strict_types=1);

namespace App\System\Domain;

final readonly class EmailTemplatePlaceholder
{
    public function __construct(
        public string $name,
        public string $description,
        public string $sampleValue,
    ) {
    }
}
