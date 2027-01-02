<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Persistence\Repository;

use App\System\Infrastructure\Persistence\Entity\EmailTemplateEntity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EmailTemplateEntity>
 */
class EmailTemplateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EmailTemplateEntity::class);
    }

    public function findByKey(string $templateKey): ?EmailTemplateEntity
    {
        return $this->find($templateKey);
    }

    /**
     * Loads all customized email templates in a single query indexed by template_key.
     *
     * @return array<string, EmailTemplateEntity>
     */
    public function findAllIndexedByKey(): array
    {
        /** @var list<EmailTemplateEntity> $entities */
        $entities = $this->createQueryBuilder('t')
            ->orderBy('t.templateKey', 'ASC')
            ->getQuery()
            ->getResult();

        $indexed = [];
        foreach ($entities as $entity) {
            $indexed[$entity->getTemplateKey()] = $entity;
        }

        return $indexed;
    }

    public function save(EmailTemplateEntity $entity): void
    {
        $em = $this->getEntityManager();
        $em->persist($entity);
        $em->flush();
    }

    public function deleteByKey(string $templateKey): bool
    {
        $existing = $this->find($templateKey);
        if ($existing === null) {
            return false;
        }

        $em = $this->getEntityManager();
        $em->remove($existing);
        $em->flush();

        return true;
    }
}
