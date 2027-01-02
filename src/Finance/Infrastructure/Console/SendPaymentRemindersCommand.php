<?php

declare(strict_types=1);

namespace App\Finance\Infrastructure\Console;

use App\Contracts\Audit\AuditActor;
use App\Finance\Application\FinancePaymentService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:finance:send-payment-reminders',
    description: 'Versendet automatische Zahlungserinnerungen fuer faellige, unbezahlte Genehmigungen (7-Tage-Cooldown).',
)]
final class SendPaymentRemindersCommand extends Command
{
    public function __construct(
        private readonly FinancePaymentService $paymentService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            name: 'dry-run',
            mode: InputOption::VALUE_NONE,
            description: 'Ermittelt nur die Anzahl faelliger Erinnerungen, ohne E-Mails zu versenden.',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $isDryRun = (bool) $input->getOption('dry-run');

        if ($isDryRun) {
            $preview = $this->paymentService->previewBatchDueReminders();
            $io->note(sprintf(
                'Dry-Run: %d faellige Erinnerung(en) wuerden versendet, %d uebersprungen.',
                $preview->sentCount,
                $preview->skippedCount,
            ));

            return Command::SUCCESS;
        }

        $result = $this->paymentService->sendBatchDueReminders(
            AuditActor::systemCron('cli'),
            null,
        );

        $io->success(sprintf(
            'Zahlungserinnerungen ausgefuehrt: %d versendet, %d uebersprungen.',
            $result->sentCount,
            $result->skippedCount,
        ));

        return Command::SUCCESS;
    }
}
