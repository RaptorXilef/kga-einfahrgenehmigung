<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Console;

use App\Contracts\Audit\AuditActor;
use App\Permit\Infrastructure\AntiSpam\DisposableDomainSyncService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:system:sync-spam-domains',
    description: 'Synchronisiert die Wegwerf-E-Mail-Sperrliste ohne manuelle Eintraege zu ueberschreiben.',
)]
final class SyncDisposableDomainsCommand extends Command
{
    public function __construct(
        private readonly DisposableDomainSyncService $syncService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $report = $this->syncService->syncFromConfiguredFeed(AuditActor::systemCron('cli'));
        } catch (\Throwable $e) {
            $io->error('Synchronisation fehlgeschlagen: '.$e->getMessage());

            return Command::FAILURE;
        }

        $io->success(sprintf(
            'Sperrliste synchronisiert: %d neu, %d aktualisiert, %d entfernt, %d manuelle Eintraege beibehalten (%d Domains im Feed).',
            $report->added,
            $report->updated,
            $report->removed,
            $report->preservedManual,
            $report->totalFeedDomains,
        ));

        return Command::SUCCESS;
    }
}
