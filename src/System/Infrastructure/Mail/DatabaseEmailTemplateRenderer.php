<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Mail;

use App\Contracts\Mail\EmailTemplateRendererInterface;
use App\Contracts\Mail\RenderedEmailDto;
use App\System\Domain\EmailTemplateCatalog;
use App\System\Domain\EmailTemplateRenderer;
use App\System\Infrastructure\Persistence\Repository\EmailTemplateRepository;

final readonly class DatabaseEmailTemplateRenderer implements EmailTemplateRendererInterface
{
    public function __construct(
        private EmailTemplateCatalog $catalog,
        private EmailTemplateRenderer $renderer,
        private EmailTemplateRepository $repository,
    ) {
    }

    public function render(string $templateKey, array $placeholders): RenderedEmailDto
    {
        $definition = $this->catalog->get($templateKey);
        $override = $this->repository->findByKey($definition->key);

        $subjectTemplate = $override?->getSubjectTemplate() ?? $definition->defaultSubject;
        $bodyTemplate = $override?->getBodyTemplate() ?? $definition->defaultBody;

        $rendered = $this->renderer->render($definition, $subjectTemplate, $bodyTemplate, $placeholders);

        return new RenderedEmailDto(
            subject: $rendered->subject,
            textBody: $rendered->textBody,
            paragraphs: $rendered->paragraphs,
        );
    }
}
