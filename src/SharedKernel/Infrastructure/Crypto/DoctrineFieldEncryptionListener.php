<?php

declare(strict_types=1);

namespace App\SharedKernel\Infrastructure\Crypto;

use App\Contracts\Crypto\SecretEncryptorInterface;
use App\SharedKernel\Domain\Attribute\EncryptedField;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnClearEventArgs;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostLoadEventArgs;
use Doctrine\ORM\Events;
use Symfony\Contracts\Service\ResetInterface;

#[AsDoctrineListener(event: Events::onFlush)]
#[AsDoctrineListener(event: Events::postFlush)]
#[AsDoctrineListener(event: Events::postLoad)]
#[AsDoctrineListener(event: Events::onClear)]
final class DoctrineFieldEncryptionListener implements ResetInterface
{
    /** @var array<class-string, list<\ReflectionProperty>> */
    private array $propertyCache = [];

    /** @var \SplObjectStorage<object, list<array{property: \ReflectionProperty, plaintext: string}>> */
    private \SplObjectStorage $pendingPlaintexts;

    public function __construct(
        private readonly SecretEncryptorInterface $encryptor,
    ) {
        $this->pendingPlaintexts = new \SplObjectStorage();
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $entityManager = $args->getObjectManager();
        $unitOfWork = $entityManager->getUnitOfWork();

        $entities = array_merge(
            $unitOfWork->getScheduledEntityInsertions(),
            $unitOfWork->getScheduledEntityUpdates(),
        );

        foreach ($entities as $entity) {
            $properties = $this->getEncryptedProperties($entity::class);
            if ($properties === []) {
                continue;
            }

            $restores = [];
            foreach ($properties as $property) {
                if (!$property->isInitialized($entity)) {
                    continue;
                }

                $value = $property->getValue($entity);
                if (!is_string($value)) {
                    continue;
                }

                $restores[] = [
                    'property' => $property,
                    'plaintext' => $value,
                ];

                // Unconditional encryption (zero prefix-bypass even for strings starting with "v1:" or "v2:").
                $property->setValue($entity, $this->encryptor->encrypt($value));
            }

            if ($restores !== []) {
                $this->pendingPlaintexts[$entity] = $restores;
                $unitOfWork->recomputeSingleEntityChangeSet($entityManager->getClassMetadata($entity::class), $entity);
            }
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        try {
            foreach ($this->pendingPlaintexts as $entity) {
                $restores = $this->pendingPlaintexts[$entity];
                foreach ($restores as $entry) {
                    $entry['property']->setValue($entity, $entry['plaintext']);
                }
            }
        } finally {
            $this->pendingPlaintexts = new \SplObjectStorage();
        }
    }

    public function postLoad(PostLoadEventArgs $args): void
    {
        $entity = $args->getObject();
        $properties = $this->getEncryptedProperties($entity::class);
        if ($properties === []) {
            return;
        }

        foreach ($properties as $property) {
            if (!$property->isInitialized($entity)) {
                continue;
            }

            $value = $property->getValue($entity);
            if (!is_string($value)) {
                continue;
            }

            $property->setValue($entity, $this->encryptor->decrypt($value));
        }
    }

    public function onClear(OnClearEventArgs $args): void
    {
        $this->pendingPlaintexts = new \SplObjectStorage();
    }

    public function reset(): void
    {
        $this->pendingPlaintexts = new \SplObjectStorage();
    }

    /**
     * @param class-string $className
     *
     * @return list<\ReflectionProperty>
     */
    private function getEncryptedProperties(string $className): array
    {
        if (isset($this->propertyCache[$className])) {
            return $this->propertyCache[$className];
        }

        $properties = [];
        $seenNames = [];
        $reflectionClass = new \ReflectionClass($className);

        while ($reflectionClass !== false) {
            foreach ($reflectionClass->getProperties() as $property) {
                $propertyName = $property->getName();
                if (isset($seenNames[$propertyName])) {
                    continue;
                }

                if ($property->getAttributes(EncryptedField::class) !== []) {
                    $seenNames[$propertyName] = true;
                    $properties[] = $property;
                }
            }

            $reflectionClass = $reflectionClass->getParentClass();
        }

        $this->propertyCache[$className] = $properties;

        return $properties;
    }
}
