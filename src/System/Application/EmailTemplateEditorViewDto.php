<?php

declare(strict_types=1);

namespace App\System\Application;

use App\System\Domain\EmailTemplateDefinition;
use App\System\Domain\RenderedEmailContent;

final readonly class EmailTemplateEditorViewDto
{
    public function __construct(
        public EmailTemplateDefinition $definition,
        public string $subjectTemplate,
        public string $bodyTemplate,
        public bool $isCustomized,
        public ?\DateTimeImmutable $updatedAt,
        public RenderedEmailContent $preview,
    ) {
    }
}
