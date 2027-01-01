<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Console;

use App\Contracts\Audit\AuditActor;
use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Contracts\Crypto\CryptoException;
use App\SharedKernel\Infrastructure\Crypto\SecretRotationService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:security:rotate-encryption-key',
    description: 'Prueft oder rotiert verschluesselte Felder auf den aktuellen APP_ENCRYPTION_KEY.',
)]
final class RotateEncryptionKeyCommand extends Command
{
    public function __construct(
        private readonly SecretRotationService $rotationService,
        private readonly AuditLoggerInterface $auditLogger,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Nur Prueflauf ohne Datenbank-Schreibzugriffe (Standard).')
            ->addOption('execute', null, InputOption::VALUE_NONE, 'Fuehrt die Neuverschluesselung transaktional aus.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRunFlag = (bool) $input->getOption('dry-run');
        $executeFlag = (bool) $input->getOption('execute');

        if ($dryRunFlag && $executeFlag) {
            $io->error('Die Optionen --dry-run und --execute duerfen nicht gleichzeitig angegeben werden.');

            return Command::INVALID;
        }

        try {
            $report = $this->rotationService->run($executeFlag);
        } catch (CryptoException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $tableRows = [];
        foreach ($report->participants as $participant) {
            $tableRows[] = [
                $participant->participantName,
                (string) $participant->total,
                (string) $participant->wouldRotate,
                (string) $participant->rotated,
                (string) $participant->alreadyCurrent,
                (string) count($participant->errors),
            ];
        }

        $io->table(
            ['Teilnehmer', 'Gesamt', 'Rotation noetig', 'Rotiert', 'Aktuell', 'Fehler'],
            $tableRows,
        );

        if ($report->hasErrors()) {
            $io->error(sprintf(
                'Dry-Run fehlgeschlagen (%d Fehler). Es wurden keine Daten veraendert.',
                $report->totalErrors(),
            ));

            foreach ($report->participants as $participant) {
                foreach ($participant->errors as $error) {
                    $io->writeln(sprintf('  - [%s] %s', $participant->participantName, $error));
                }
            }

            return Command::FAILURE;
        }

        if ($report->executed) {
            $this->auditLogger->log(new AuditEntry(
                action: 'system.encryption.key_rotated',
                actor: AuditActor::systemCron('app:security:rotate-encryption-key'),
                targetType: 'encryption',
                targetId: null,
                context: [
                    'total' => $report->totalRecords(),
                    'rotated' => $report->totalRotated(),
                    'already_current' => $report->totalAlreadyCurrent(),
                ],
            ));

            $io->success(sprintf(
                'Schluesselrotation abgeschlossen: %d von %d Eintraegen rotiert (%d bereits aktuell).',
                $report->totalRotated(),
                $report->totalRecords(),
                $report->totalAlreadyCurrent(),
            ));

            return Command::SUCCESS;
        }

        $io->success(sprintf(
            'Dry-Run erfolgreich: %d von %d Eintraegen wuerden rotiert (%d bereits aktuell). Zum Ausfuehren --execute angeben.',
            $report->totalWouldRotate(),
            $report->totalRecords(),
            $report->totalAlreadyCurrent(),
        ));

        return Command::SUCCESS;
    }
}
