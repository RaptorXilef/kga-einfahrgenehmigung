<?php

declare(strict_types=1);

namespace App\Permit\Domain;

final readonly class PermitLifecyclePolicy
{
    public function assertCanSuspend(PermitLifecycleState $state, bool $isSuspended, bool $isAnonymized): void
    {
        if ($isAnonymized) {
            throw new PermitDomainException('Anonymisierte Genehmigungen koennen nicht gesperrt werden.');
        }

        if ($state !== PermitLifecycleState::ACTIVE) {
            throw new PermitDomainException('Nur aktive Genehmigungen koennen gesperrt werden.');
        }

        if ($isSuspended) {
            throw new PermitDomainException('Genehmigung ist bereits gesperrt.');
        }
    }

    public function assertCanUnsuspend(PermitLifecycleState $state, bool $isSuspended, bool $isAnonymized): void
    {
        if ($isAnonymized) {
            throw new PermitDomainException('Anonymisierte Genehmigungen koennen nicht entsperrt werden.');
        }

        if ($state !== PermitLifecycleState::ACTIVE) {
            throw new PermitDomainException('Nur aktive Genehmigungen koennen entsperrt werden.');
        }

        if (!$isSuspended) {
            throw new PermitDomainException('Genehmigung ist aktuell nicht gesperrt.');
        }
    }

    public function assertCanMarkPaid(
        PermitLifecycleState $state,
        PermitPaymentStatus $paymentStatus,
        bool $isAnonymized,
    ): void {
        if ($isAnonymized) {
            throw new PermitDomainException('Anonymisierte Genehmigungen koennen nicht als bezahlt markiert werden.');
        }

        if ($state === PermitLifecycleState::CANCELLED) {
            throw new PermitDomainException('Stornierte Genehmigungen koennen nicht als bezahlt markiert werden.');
        }

        if ($paymentStatus->isSettled()) {
            throw new PermitDomainException('Zahlung der Genehmigung ist bereits abgeschlossen.');
        }
    }

    public function assertCanMarkUnpaid(
        PermitLifecycleState $state,
        PermitPaymentStatus $paymentStatus,
        bool $isAnonymized,
    ): void {
        if ($isAnonymized) {
            throw new PermitDomainException('Anonymisierte Genehmigungen koennen nicht als offen markiert werden.');
        }

        if ($state === PermitLifecycleState::CANCELLED) {
            throw new PermitDomainException('Stornierte Genehmigungen koennen nicht als offen markiert werden.');
        }

        if ($paymentStatus === PermitPaymentStatus::UNPAID) {
            throw new PermitDomainException('Zahlung der Genehmigung ist bereits als offen markiert.');
        }

        if ($paymentStatus === PermitPaymentStatus::FREE) {
            throw new PermitDomainException('Kostenfreie Genehmigungen koennen nicht als offen markiert werden.');
        }
    }

    public function assertCanWaivePayment(
        PermitLifecycleState $state,
        PermitPaymentStatus $paymentStatus,
        bool $isAnonymized,
    ): void {
        if ($isAnonymized) {
            throw new PermitDomainException('Anonymisierte Genehmigungen koennen nicht erlassen werden.');
        }

        if ($state === PermitLifecycleState::CANCELLED) {
            throw new PermitDomainException('Stornierte Genehmigungen koennen nicht erlassen werden.');
        }

        if ($paymentStatus->isSettled()) {
            throw new PermitDomainException('Zahlung der Genehmigung ist bereits abgeschlossen.');
        }
    }

    public function assertCanCancel(PermitLifecycleState $state, bool $isAnonymized): void
    {
        if ($isAnonymized) {
            throw new PermitDomainException('Anonymisierte Genehmigungen koennen nicht storniert werden.');
        }

        if ($state !== PermitLifecycleState::ACTIVE) {
            throw new PermitDomainException('Nur aktive Genehmigungen koennen storniert werden.');
        }
    }

    public function assertCanArchive(PermitLifecycleState $state, bool $isAnonymized): void
    {
        if ($isAnonymized) {
            throw new PermitDomainException('Anonymisierte Genehmigungen koennen nicht archiviert werden.');
        }

        if ($state !== PermitLifecycleState::ACTIVE) {
            throw new PermitDomainException('Nur aktive Genehmigungen koennen archiviert werden.');
        }
    }

    public function assertCanAnonymize(bool $isAnonymized): void
    {
        if ($isAnonymized) {
            throw new PermitDomainException('Genehmigung ist bereits anonymisiert.');
        }
    }

    public function assertCanEdit(PermitLifecycleState $state, bool $isAnonymized): void
    {
        if ($isAnonymized) {
            throw new PermitDomainException('Anonymisierte Genehmigungen koennen nicht bearbeitet werden.');
        }

        if ($state !== PermitLifecycleState::ACTIVE) {
            throw new PermitDomainException('Nur aktive Genehmigungen koennen bearbeitet werden.');
        }
    }
}
