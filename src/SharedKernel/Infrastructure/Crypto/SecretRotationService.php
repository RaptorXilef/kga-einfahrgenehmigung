<?php

declare(strict_types=1);

namespace App\SharedKernel\Infrastructure\Crypto;

use App\Contracts\Crypto\CryptoException;
use App\Contracts\Crypto\SecretRotationParticipantInterface;
use App\Contracts\Crypto\SecretRotationParticipantReport;
use App\Contracts\Crypto\SecretRotationReport;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

final readonly class SecretRotationService
{
    /**
     * @param iterable<SecretRotationParticipantInterface> $participants
     */
    public function __construct(
        #[AutowireIterator('app.secret_rotation_participant')]
        private iterable $participants,
        private Connection $connection,
    ) {
    }

    public function run(bool $execute = false): SecretRotationReport
    {
        $participantList = [];
        foreach ($this->participants as $participant) {
            $participantList[] = $participant;
        }

        // Always execute a full dry-run validation pass across ALL participants before opening any write transaction.
        $dryRunResults = [];
        foreach ($participantList as $participant) {
            $dryRunResults[] = $participant->dryRun();
        }

        $dryRunReport = new SecretRotationReport(false, $dryRunResults);
        if (!$execute || $dryRunReport->hasErrors()) {
            return $dryRunReport;
        }

        /** @var list<SecretRotationParticipantReport> $executedResults */
        $executedResults = $this->connection->transactional(static function () use ($participantList): array {
            $results = [];
            foreach ($participantList as $participant) {
                $result = $participant->rotate();
                if ($result->hasErrors()) {
                    throw new CryptoException(sprintf('Schluesselrotation fuer Teilnehmer "%s" fehlgeschlagen; Transaktion wird zurueckgerollt.', $participant->getName()));
                }

                $results[] = $result;
            }

            return $results;
        });

        return new SecretRotationReport(true, $executedResults);
    }
}
