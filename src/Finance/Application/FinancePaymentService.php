<?php

declare(strict_types=1);

namespace App\Finance\Application;

use App\Contracts\Audit\AuditActor;
use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Contracts\Finance\FinanceOperationException;
use App\Contracts\Finance\FinancePermitPortInterface;
use App\Contracts\Finance\FinancePermitRecordDto;
use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Domain\MoneyCents;
use App\SharedKernel\Domain\Time\AppTimezone;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Twig\Environment;

final readonly class FinancePaymentService
{
    public function __construct(
        private FinancePermitPortInterface $permitPort,
        private AuditLoggerInterface $auditLogger,
        private ClockInterface $clock,
        private MailerInterface $mailer,
        private Environment $twig,
        #[Autowire(param: 'app.association_name')]
        private string $associationName = 'KGA Einfahrgenehmigung',
        #[Autowire(param: 'app.mail_from')]
        private string $mailFrom = 'noreply@example.test',
    ) {
    }

    public function markPaid(
        string $permitId,
        ?string $berlinDateYmd,
        bool $sendConfirmationEmail,
        AuditActor $actor,
        ?string $ipAddress,
    ): FinancePermitRecordDto {
        $paidAtUtc = $this->resolvePaidAtUtc($berlinDateYmd);
        $updated = $this->permitPort->markAsPaid($permitId, $paidAtUtc);

        $emailSent = false;
        if (
            $sendConfirmationEmail
            && !$updated->isAnonymized
            && $updated->applicantEmail !== null
            && trim($updated->applicantEmail) !== ''
        ) {
            $this->sendPaymentConfirmationEmail($updated);
            $emailSent = true;
        }

        $berlinPaidDate = ($updated->paidAt ?? $paidAtUtc)
            ->setTimezone(AppTimezone::default())
            ->format('Y-m-d');

        $this->auditLogger->log(new AuditEntry(
            action: 'finance.payment_marked_paid',
            actor: $actor,
            targetType: 'permit',
            targetId: $updated->id,
            context: [
                'permit_id' => $updated->id,
                'permit_code' => $updated->code,
                'price_cents' => $updated->priceCents,
                'paid_date_local' => $berlinPaidDate,
                'confirmation_email_sent' => $emailSent,
            ],
            ipAddress: $ipAddress,
        ));

        return $updated;
    }

    public function sendSingleReminder(
        string $permitId,
        bool $forceManual,
        AuditActor $actor,
        ?string $ipAddress,
    ): FinancePermitRecordDto {
        $record = $this->permitPort->findByIdForFinance($permitId);
        if ($record === null) {
            throw new FinanceOperationException('Genehmigung wurde nicht gefunden.');
        }

        if ($record->isAnonymized) {
            throw new FinanceOperationException('Fuer anonymisierte Genehmigungen kann keine Erinnerung versendet werden.');
        }

        if ($record->lifecycleState === 'cancelled') {
            throw new FinanceOperationException('Fuer stornierte Genehmigungen kann keine Erinnerung versendet werden.');
        }

        if ($record->paymentStatus !== 'unpaid') {
            throw new FinanceOperationException('Diese Genehmigung ist nicht mehr offen (Zahlung bereits abgeschlossen).');
        }

        if ($record->applicantEmail === null || trim($record->applicantEmail) === '') {
            throw new FinanceOperationException('Fuer diese Genehmigung ist keine E-Mail-Adresse hinterlegt.');
        }

        if (!$forceManual && !$record->canSendReminder) {
            throw new FinanceOperationException('Zahlungserinnerung befindet sich noch in der 7-Tage-Sperrfrist (Cooldown).');
        }

        $now = $this->clock->now();
        $this->sendPaymentReminderEmail($record);
        $updated = $this->permitPort->recordReminderSent($record->id, $now);

        $this->auditLogger->log(new AuditEntry(
            action: 'finance.reminder_sent',
            actor: $actor,
            targetType: 'permit',
            targetId: $updated->id,
            context: [
                'permit_id' => $updated->id,
                'permit_code' => $updated->code,
                'overdue_level' => $record->overdueLevel,
                'force_manual' => $forceManual,
            ],
            ipAddress: $ipAddress,
        ));

        return $updated;
    }

    public function sendBatchDueReminders(AuditActor $actor, ?string $ipAddress): FinanceBatchReminderResult
    {
        $candidates = $this->permitPort->findDueForReminder(100);
        $now = $this->clock->now();

        $sentCount = 0;
        $skippedCount = 0;

        foreach ($candidates as $record) {
            if (
                $record->isAnonymized
                || $record->isSuspended
                || $record->lifecycleState !== 'active'
                || $record->paymentStatus !== 'unpaid'
                || !$record->canSendReminder
                || $record->applicantEmail === null
                || trim($record->applicantEmail) === ''
            ) {
                ++$skippedCount;
                continue;
            }

            $this->sendPaymentReminderEmail($record);
            $this->permitPort->recordReminderSent($record->id, $now);
            ++$sentCount;
        }

        $this->auditLogger->log(new AuditEntry(
            action: 'finance.reminders_batch_sent',
            actor: $actor,
            targetType: 'finance',
            targetId: null,
            context: [
                'sent_count' => $sentCount,
                'skipped_count' => $skippedCount,
            ],
            ipAddress: $ipAddress,
        ));

        return new FinanceBatchReminderResult(
            sentCount: $sentCount,
            skippedCount: $skippedCount,
        );
    }

    private function resolvePaidAtUtc(?string $berlinDateYmd): \DateTimeImmutable
    {
        $trimmed = $berlinDateYmd !== null ? trim($berlinDateYmd) : '';
        if ($trimmed === '') {
            return $this->clock->now()->setTimezone(new \DateTimeZone('UTC'));
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) !== 1) {
            throw new FinanceOperationException('Ungueltiges Zahlungsdatum. Bitte Format JJJJ-MM-TT verwenden.');
        }

        $berlinTz = AppTimezone::default();
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $trimmed.' 12:00:00', $berlinTz);
        if ($parsed === false || $parsed->format('Y-m-d') !== $trimmed) {
            throw new FinanceOperationException('Ungueltiges Zahlungsdatum.');
        }

        return $parsed->setTimezone(new \DateTimeZone('UTC'));
    }

    private function sendPaymentConfirmationEmail(FinancePermitRecordDto $record): void
    {
        assert($record->applicantEmail !== null);

        $berlinTz = AppTimezone::default();
        $amountFormatted = MoneyCents::fromCents($record->priceCents)->toEuroFormatted();
        $paidDateFormatted = ($record->paidAt ?? $this->clock->now())->setTimezone($berlinTz)->format('d.m.Y');
        $validFromFormatted = $record->validFrom->setTimezone($berlinTz)->format('d.m.Y');
        $validUntilFormatted = $record->validUntil->setTimezone($berlinTz)->format('d.m.Y');
        $recipientName = $record->applicantName ?? 'Antragsteller';

        $htmlBody = $this->twig->render('emails/payment_confirmed.html.twig', [
            'association_name' => $this->associationName,
            'applicant_name' => $recipientName,
            'permit_code' => $record->code,
            'template_label' => $record->templateLabel,
            'plot_number' => $record->plotNumberDisplay,
            'valid_from' => $validFromFormatted,
            'valid_until' => $validUntilFormatted,
            'amount_formatted' => $amountFormatted,
            'paid_date' => $paidDateFormatted,
        ]);

        $textBody = implode("\n", [
            sprintf('%s - Zahlungsbestaetigung (%s)', $this->associationName, $record->code),
            '',
            sprintf('Guten Tag %s,', $recipientName),
            '',
            sprintf('wir bestaetigen den Zahlungseingang fuer Ihre Einfahrgenehmigung %s.', $record->code),
            sprintf('Vorlage: %s', $record->templateLabel),
            sprintf('Parzelle: %s', $record->plotNumberDisplay),
            sprintf('Zeitraum: %s bis %s', $validFromFormatted, $validUntilFormatted),
            sprintf('Bezahlter Betrag: %s', $amountFormatted),
            sprintf('Zahlungsdatum: %s', $paidDateFormatted),
        ]);

        $message = (new Email())
            ->from(new Address($this->mailFrom, $this->associationName))
            ->to($record->applicantEmail)
            ->subject(sprintf('[%s] Zahlungsbestaetigung fuer Genehmigung %s', $this->associationName, $record->code))
            ->text($textBody)
            ->html($htmlBody);

        $this->mailer->send($message);
    }

    private function sendPaymentReminderEmail(FinancePermitRecordDto $record): void
    {
        assert($record->applicantEmail !== null);

        $berlinTz = AppTimezone::default();
        $amountFormatted = MoneyCents::fromCents($record->priceCents)->toEuroFormatted();
        $dueDateFormatted = $record->dueDate->setTimezone($berlinTz)->format('d.m.Y');
        $validFromFormatted = $record->validFrom->setTimezone($berlinTz)->format('d.m.Y');
        $validUntilFormatted = $record->validUntil->setTimezone($berlinTz)->format('d.m.Y');
        $recipientName = $record->applicantName ?? 'Antragsteller';

        $htmlBody = $this->twig->render('emails/payment_reminder.html.twig', [
            'association_name' => $this->associationName,
            'applicant_name' => $recipientName,
            'permit_code' => $record->code,
            'template_label' => $record->templateLabel,
            'plot_number' => $record->plotNumberDisplay,
            'valid_from' => $validFromFormatted,
            'valid_until' => $validUntilFormatted,
            'amount_formatted' => $amountFormatted,
            'due_date' => $dueDateFormatted,
            'sepa_reference' => $record->sepaReference,
        ]);

        $textBody = implode("\n", [
            sprintf('%s - Zahlungserinnerung (%s)', $this->associationName, $record->code),
            '',
            sprintf('Guten Tag %s,', $recipientName),
            '',
            sprintf('fuer Ihre Einfahrgenehmigung %s wurde bislang noch kein Zahlungseingang verbucht.', $record->code),
            sprintf('Offener Betrag: %s', $amountFormatted),
            sprintf('Faellig am: %s', $dueDateFormatted),
            sprintf('Verwendungszweck: %s', $record->sepaReference),
            sprintf('Zeitraum: %s bis %s (Parzelle %s)', $validFromFormatted, $validUntilFormatted, $record->plotNumberDisplay),
            '',
            'Falls Sie den Betrag bereits ueberwiesen haben, betrachten Sie diese Erinnerung bitte als gegenstandslos.',
        ]);

        $message = (new Email())
            ->from(new Address($this->mailFrom, $this->associationName))
            ->to($record->applicantEmail)
            ->subject(sprintf('[%s] Zahlungserinnerung fuer Genehmigung %s', $this->associationName, $record->code))
            ->text($textBody)
            ->html($htmlBody);

        $this->mailer->send($message);
    }
}
