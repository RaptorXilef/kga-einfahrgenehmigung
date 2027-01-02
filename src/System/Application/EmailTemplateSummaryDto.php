<?php

declare(strict_types=1);

namespace App\System\Application;

final readonly class EmailTemplateSummaryDto
{
    public function __construct(
        public string $key,
        public string $label,
        public string $description,
        public bool $isCustomized,
        public ?\DateTimeImmutable $updatedAt,
        public string $subjectTemplate,
    ) {
    }
}
