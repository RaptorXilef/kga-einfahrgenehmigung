<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\AntiSpam;

use App\Contracts\Audit\AuditActor;
use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Permit\Domain\EmailDomainPolicy;
use App\Permit\Domain\PermitDomainException;
use App\Permit\Infrastructure\Persistence\Entity\DisposableEmailDomainEntity;
use App\Permit\Infrastructure\Persistence\Repository\DisposableEmailDomainRepository;
use App\SharedKernel\Domain\ClockInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class DisposableDomainSyncService
{
    private const int MAX_FEED_BYTES = 5_242_880; // 5 MiB guard

    public function __construct(
        private HttpClientInterface $httpClient,
        private DisposableEmailDomainRepository $repository,
        private EntityManagerInterface $entityManager,
        private EmailDomainPolicy $domainPolicy,
        private ClockInterface $clock,
        private AuditLoggerInterface $auditLogger,
        #[Autowire(param: 'app.disposable_feed_url')]
        private string $feedUrl,
    ) {
    }

    public function syncFromConfiguredFeed(AuditActor $actor): DisposableDomainSyncReport
    {
        $url = trim($this->feedUrl);
        if ($url === '' || !str_starts_with($url, 'https://')) {
            throw new \RuntimeException('Die konfigurierte Sperrlisten-URL muss mit https:// beginnen.');
        }

        $response = $this->httpClient->request('GET', $url, [
            'timeout' => 5.0,
            'max_duration' => 10.0,
            'max_redirects' => 3,
            'headers' => [
                'Accept' => 'application/json, text/plain;q=0.9',
            ],
        ]);

        if ($response->getStatusCode() !== 200) {
            throw new \RuntimeException(sprintf('Sperrlisten-Abruf fehlgeschlagen (HTTP %d).', $response->getStatusCode()));
        }

        $body = $response->getContent(false);
        if (strlen($body) > self::MAX_FEED_BYTES) {
            throw new \RuntimeException('Sperrlisten-Antwort ueberschreitet die zulaessige Groesse.');
        }

        return $this->syncRawPayload($body, $actor);
    }

    public function syncRawPayload(string $rawBody, AuditActor $actor): DisposableDomainSyncReport
    {
        $parsedDomains = $this->parseDomains($rawBody);
        $now = $this->clock->now();
        $existing = $this->repository->findAllIndexedByDomain();

        $added = 0;
        $updated = 0;
        $removed = 0;
        $preservedManual = 0;

        /** @var array<string, true> $feedSet */
        $feedSet = [];
        foreach ($parsedDomains as $domain) {
            $feedSet[$domain] = true;

            if (isset($existing[$domain])) {
                $entity = $existing[$domain];
                if ($entity->isManual()) {
                    ++$preservedManual;
                    continue;
                }

                if ($entity->getSource() === DisposableEmailDomainEntity::SOURCE_BUILTIN) {
                    continue;
                }

                $entity->markSynced($now);
                ++$updated;
                continue;
            }

            $entity = new DisposableEmailDomainEntity(
                id: Uuid::v4()->toRfc4122(),
                domain: $domain,
                listType: DisposableEmailDomainEntity::LIST_BLOCK,
                source: DisposableEmailDomainEntity::SOURCE_SYNC,
                updatedAt: $now,
            );
            $this->entityManager->persist($entity);
            ++$added;
        }

        foreach ($existing as $domain => $entity) {
            if ($entity->getSource() === DisposableEmailDomainEntity::SOURCE_SYNC && !isset($feedSet[$domain])) {
                $this->entityManager->remove($entity);
                ++$removed;
            }
        }

        $this->entityManager->flush();

        $report = new DisposableDomainSyncReport(
            added: $added,
            updated: $updated,
            removed: $removed,
            preservedManual: $preservedManual,
            totalFeedDomains: count($feedSet),
        );

        $this->auditLogger->log(new AuditEntry(
            action: 'system.spam_domains.synced',
            actor: $actor,
            targetType: 'disposable_email_domains',
            targetId: 'sync',
            context: [
                'added' => $report->added,
                'updated' => $report->updated,
                'removed' => $report->removed,
                'preserved_manual' => $report->preservedManual,
                'total_feed_domains' => $report->totalFeedDomains,
            ],
        ));

        return $report;
    }

    /**
     * @return list<string>
     */
    private function parseDomains(string $rawBody): array
    {
        $trimmed = trim($rawBody);
        if ($trimmed === '') {
            return [];
        }

        $rawEntries = [];
        if (str_starts_with($trimmed, '[') || str_starts_with($trimmed, '{')) {
            try {
                $decoded = json_decode($trimmed, true, 16, JSON_THROW_ON_ERROR);
                if (is_array($decoded)) {
                    foreach ($decoded as $key => $value) {
                        if (is_string($value)) {
                            $rawEntries[] = $value;
                        } elseif (is_string($key) && is_bool($value) && $value) {
                            $rawEntries[] = $key;
                        }
                    }
                }
            } catch (\JsonException $e) {
                throw new \RuntimeException('Sperrlisten-JSON konnte nicht verarbeitet werden.', previous: $e);
            }
        } else {
            $lines = preg_split('/\R/', $trimmed) ?: [];
            foreach ($lines as $line) {
                $cleanLine = trim($line);
                if ($cleanLine !== '' && !str_starts_with($cleanLine, '#')) {
                    $rawEntries[] = $cleanLine;
                }
            }
        }

        $valid = [];
        foreach ($rawEntries as $entry) {
            try {
                $normalized = $this->domainPolicy->normalizeDomain($entry);
                if (strlen($normalized) <= 191) {
                    $valid[$normalized] = true;
                }
            } catch (PermitDomainException) {
                continue;
            }
        }

        return array_keys($valid);
    }
}
