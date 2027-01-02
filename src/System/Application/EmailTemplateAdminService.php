<?php

declare(strict_types=1);

namespace App\System\Application;

use App\Contracts\Audit\AuditActor;
use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\SharedKernel\Domain\ClockInterface;
use App\System\Domain\EmailTemplateCatalog;
use App\System\Domain\EmailTemplateDefinition;
use App\System\Domain\EmailTemplateRenderer;
use App\System\Domain\RenderedEmailContent;
use App\System\Infrastructure\Persistence\Entity\EmailTemplateEntity;
use App\System\Infrastructure\Persistence\Repository\EmailTemplateRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class EmailTemplateAdminService
{
    public function __construct(
        private EmailTemplateCatalog $catalog,
        private EmailTemplateRenderer $renderer,
        private EmailTemplateRepository $repository,
        private AuditLoggerInterface $auditLogger,
        private ClockInterface $clock,
        #[Autowire(param: 'app.association_name')]
        private string $associationName = 'KGA Einfahrgenehmigung',
    ) {
    }

    /**
     * @return list<EmailTemplateSummaryDto>
     */
    public function listAll(): array
    {
        $overrides = $this->repository->findAllIndexedByKey();
        $summaries = [];

        foreach ($this->catalog->all() as $definition) {
            $override = $overrides[$definition->key] ?? null;
            $summaries[] = new EmailTemplateSummaryDto(
                key: $definition->key,
                label: $definition->label,
                description: $definition->description,
                isCustomized: $override !== null,
                updatedAt: $override?->getUpdatedAt(),
                subjectTemplate: $override !== null ? $override->getSubjectTemplate() : $definition->defaultSubject,
            );
        }

        return $summaries;
    }

    public function getEditorView(string $templateKey): EmailTemplateEditorViewDto
    {
        $definition = $this->catalog->get($templateKey);
        $override = $this->repository->findByKey($definition->key);

        $subjectTemplate = $override?->getSubjectTemplate() ?? $definition->defaultSubject;
        $bodyTemplate = $override?->getBodyTemplate() ?? $definition->defaultBody;

        $preview = $this->renderer->render(
            $definition,
            $subjectTemplate,
            $bodyTemplate,
            $this->buildSampleValues($definition),
        );

        return new EmailTemplateEditorViewDto(
            definition: $definition,
            subjectTemplate: $subjectTemplate,
            bodyTemplate: $bodyTemplate,
            isCustomized: $override !== null,
            updatedAt: $override?->getUpdatedAt(),
            preview: $preview,
        );
    }

    public function previewDraft(
        string $templateKey,
        string $subjectTemplate,
        string $bodyTemplate,
    ): RenderedEmailContent {
        $definition = $this->catalog->get($templateKey);
        $this->renderer->validate($definition, $subjectTemplate, $bodyTemplate);

        return $this->renderer->render(
            $definition,
            $subjectTemplate,
            $bodyTemplate,
            $this->buildSampleValues($definition),
        );
    }

    public function saveOverride(
        string $templateKey,
        string $subjectTemplate,
        string $bodyTemplate,
        AuditActor $actor,
        ?string $ipAddress,
    ): EmailTemplateEntity {
        $definition = $this->catalog->get($templateKey);
        $this->renderer->validate($definition, $subjectTemplate, $bodyTemplate);

        $normalizedSubject = trim($subjectTemplate);
        $normalizedBody = trim(str_replace(["\r\n", "\r"], "\n", $bodyTemplate));
        $now = $this->clock->now();

        $entity = $this->repository->findByKey($definition->key);
        if ($entity === null) {
            $entity = new EmailTemplateEntity(
                templateKey: $definition->key,
                subjectTemplate: $normalizedSubject,
                bodyTemplate: $normalizedBody,
                updatedByUserId: $actor->userId,
                updatedAt: $now,
            );
        } else {
            $entity->updateContent(
                subjectTemplate: $normalizedSubject,
                bodyTemplate: $normalizedBody,
                updatedByUserId: $actor->userId,
                updatedAt: $now,
            );
        }

        $this->repository->save($entity);

        $this->auditLogger->log(new AuditEntry(
            action: 'system.email_template.updated',
            actor: $actor,
            targetType: 'email_template',
            targetId: $definition->key,
            context: [
                'template_key' => $definition->key,
            ],
            ipAddress: $ipAddress,
        ));

        return $entity;
    }

    public function resetToDefault(
        string $templateKey,
        AuditActor $actor,
        ?string $ipAddress,
    ): bool {
        $definition = $this->catalog->get($templateKey);
        $deleted = $this->repository->deleteByKey($definition->key);

        $this->auditLogger->log(new AuditEntry(
            action: 'system.email_template.reset',
            actor: $actor,
            targetType: 'email_template',
            targetId: $definition->key,
            context: [
                'template_key' => $definition->key,
                'was_customized' => $deleted,
            ],
            ipAddress: $ipAddress,
        ));

        return $deleted;
    }

    /**
     * @return array<string, string>
     */
    private function buildSampleValues(EmailTemplateDefinition $definition): array
    {
        $samples = $definition->sampleValues();
        if (isset($samples['vereinsname'])) {
            $samples['vereinsname'] = $this->associationName;
        }

        return $samples;
    }
}
