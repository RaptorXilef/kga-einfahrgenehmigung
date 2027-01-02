<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Persistence\Entity;

use App\System\Infrastructure\Persistence\Repository\EmailTemplateRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EmailTemplateRepository::class)]
#[ORM\Table(name: 'email_templates')]
class EmailTemplateEntity
{
    #[ORM\Id]
    #[ORM\Column(name: 'template_key', type: Types::STRING, length: 64)]
    private string $templateKey;

    #[ORM\Column(name: 'subject_template', type: Types::STRING, length: 255)]
    private string $subjectTemplate;

    #[ORM\Column(name: 'body_template', type: Types::TEXT)]
    private string $bodyTemplate;

    #[ORM\Column(name: 'updated_by_user_id', type: Types::STRING, length: 36, nullable: true)]
    private ?string $updatedByUserId;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        string $templateKey,
        string $subjectTemplate,
        string $bodyTemplate,
        ?string $updatedByUserId,
        \DateTimeImmutable $updatedAt,
    ) {
        $this->templateKey = $templateKey;
        $this->subjectTemplate = $subjectTemplate;
        $this->bodyTemplate = $bodyTemplate;
        $this->updatedByUserId = $updatedByUserId;
        $this->updatedAt = $updatedAt->setTimezone(new \DateTimeZone('UTC'));
    }

    public function getTemplateKey(): string
    {
        return $this->templateKey;
    }

    public function getSubjectTemplate(): string
    {
        return $this->subjectTemplate;
    }

    public function getBodyTemplate(): string
    {
        return $this->bodyTemplate;
    }

    public function getUpdatedByUserId(): ?string
    {
        return $this->updatedByUserId;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function updateContent(
        string $subjectTemplate,
        string $bodyTemplate,
        ?string $updatedByUserId,
        \DateTimeImmutable $updatedAt,
    ): void {
        $this->subjectTemplate = $subjectTemplate;
        $this->bodyTemplate = $bodyTemplate;
        $this->updatedByUserId = $updatedByUserId;
        $this->updatedAt = $updatedAt->setTimezone(new \DateTimeZone('UTC'));
    }
}
