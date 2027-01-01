<?php

declare(strict_types=1);

namespace App\Tests\Unit\Permit\Domain;

use App\Permit\Domain\PermitDomainException;
use App\Permit\Domain\PermitLifecyclePolicy;
use App\Permit\Domain\PermitLifecycleState;
use App\Permit\Domain\PermitPaymentStatus;
use PHPUnit\Framework\TestCase;

final class PermitLifecyclePolicyTest extends TestCase
{
    private PermitLifecyclePolicy $policy;

    protected function setUp(): void
    {
        $this->policy = new PermitLifecyclePolicy();
    }

    public function testLifecycleStateHelpers(): void
    {
        self::assertTrue(PermitLifecycleState::ACTIVE->isActive());
        self::assertFalse(PermitLifecycleState::ACTIVE->isArchived());
        self::assertFalse(PermitLifecycleState::ACTIVE->isCancelled());
        self::assertSame('Aktiv', PermitLifecycleState::ACTIVE->label());

        self::assertTrue(PermitLifecycleState::ARCHIVED->isArchived());
        self::assertSame('Archiviert', PermitLifecycleState::ARCHIVED->label());

        self::assertTrue(PermitLifecycleState::CANCELLED->isCancelled());
        self::assertSame('Storniert', PermitLifecycleState::CANCELLED->label());
    }

    public function testValidTransitionsSucceed(): void
    {
        $this->policy->assertCanSuspend(PermitLifecycleState::ACTIVE, false, false);
        $this->policy->assertCanUnsuspend(PermitLifecycleState::ACTIVE, true, false);
        $this->policy->assertCanMarkPaid(PermitLifecycleState::ACTIVE, PermitPaymentStatus::UNPAID, false);
        $this->policy->assertCanMarkPaid(PermitLifecycleState::ARCHIVED, PermitPaymentStatus::UNPAID, false);
        $this->policy->assertCanMarkUnpaid(PermitLifecycleState::ACTIVE, PermitPaymentStatus::PAID, false);
        $this->policy->assertCanMarkUnpaid(PermitLifecycleState::ACTIVE, PermitPaymentStatus::WAIVED, false);
        $this->policy->assertCanMarkUnpaid(PermitLifecycleState::ARCHIVED, PermitPaymentStatus::PAID, false);
        $this->policy->assertCanWaivePayment(PermitLifecycleState::ACTIVE, PermitPaymentStatus::UNPAID, false);
        $this->policy->assertCanCancel(PermitLifecycleState::ACTIVE, false);
        $this->policy->assertCanArchive(PermitLifecycleState::ACTIVE, false);
        $this->policy->assertCanAnonymize(false);
        $this->policy->assertCanEdit(PermitLifecycleState::ACTIVE, false);

        self::addToAssertionCount(1);
    }

    public function testInvalidSuspendAndUnsuspendTransitionsThrow(): void
    {
        $this->assertThrows(fn () => $this->policy->assertCanSuspend(PermitLifecycleState::ACTIVE, true, false));
        $this->assertThrows(fn () => $this->policy->assertCanSuspend(PermitLifecycleState::CANCELLED, false, false));
        $this->assertThrows(fn () => $this->policy->assertCanSuspend(PermitLifecycleState::ARCHIVED, false, false));
        $this->assertThrows(fn () => $this->policy->assertCanSuspend(PermitLifecycleState::ACTIVE, false, true));

        $this->assertThrows(fn () => $this->policy->assertCanUnsuspend(PermitLifecycleState::ACTIVE, false, false));
        $this->assertThrows(fn () => $this->policy->assertCanUnsuspend(PermitLifecycleState::CANCELLED, true, false));
        $this->assertThrows(fn () => $this->policy->assertCanUnsuspend(PermitLifecycleState::ACTIVE, true, true));
    }

    public function testInvalidPaymentCancelArchiveEditAndAnonymizeTransitionsThrow(): void
    {
        $this->assertThrows(fn () => $this->policy->assertCanMarkPaid(PermitLifecycleState::ACTIVE, PermitPaymentStatus::PAID, false));
        $this->assertThrows(fn () => $this->policy->assertCanMarkPaid(PermitLifecycleState::CANCELLED, PermitPaymentStatus::UNPAID, false));
        $this->assertThrows(fn () => $this->policy->assertCanMarkPaid(PermitLifecycleState::ACTIVE, PermitPaymentStatus::UNPAID, true));

        $this->assertThrows(fn () => $this->policy->assertCanMarkUnpaid(PermitLifecycleState::ACTIVE, PermitPaymentStatus::UNPAID, false));
        $this->assertThrows(fn () => $this->policy->assertCanMarkUnpaid(PermitLifecycleState::ACTIVE, PermitPaymentStatus::FREE, false));
        $this->assertThrows(fn () => $this->policy->assertCanMarkUnpaid(PermitLifecycleState::CANCELLED, PermitPaymentStatus::PAID, false));
        $this->assertThrows(fn () => $this->policy->assertCanMarkUnpaid(PermitLifecycleState::ACTIVE, PermitPaymentStatus::PAID, true));

        $this->assertThrows(fn () => $this->policy->assertCanWaivePayment(PermitLifecycleState::ACTIVE, PermitPaymentStatus::FREE, false));
        $this->assertThrows(fn () => $this->policy->assertCanWaivePayment(PermitLifecycleState::CANCELLED, PermitPaymentStatus::UNPAID, false));
        $this->assertThrows(fn () => $this->policy->assertCanWaivePayment(PermitLifecycleState::ACTIVE, PermitPaymentStatus::UNPAID, true));

        $this->assertThrows(fn () => $this->policy->assertCanCancel(PermitLifecycleState::CANCELLED, false));
        $this->assertThrows(fn () => $this->policy->assertCanCancel(PermitLifecycleState::ARCHIVED, false));
        $this->assertThrows(fn () => $this->policy->assertCanCancel(PermitLifecycleState::ACTIVE, true));

        $this->assertThrows(fn () => $this->policy->assertCanArchive(PermitLifecycleState::ARCHIVED, false));
        $this->assertThrows(fn () => $this->policy->assertCanArchive(PermitLifecycleState::CANCELLED, false));
        $this->assertThrows(fn () => $this->policy->assertCanArchive(PermitLifecycleState::ACTIVE, true));

        $this->assertThrows(fn () => $this->policy->assertCanAnonymize(true));

        $this->assertThrows(fn () => $this->policy->assertCanEdit(PermitLifecycleState::ARCHIVED, false));
        $this->assertThrows(fn () => $this->policy->assertCanEdit(PermitLifecycleState::CANCELLED, false));
        $this->assertThrows(fn () => $this->policy->assertCanEdit(PermitLifecycleState::ACTIVE, true));
    }

    private function assertThrows(\Closure $callback): void
    {
        try {
            $callback();
            self::fail('Expected PermitDomainException to be thrown.');
        } catch (PermitDomainException) {
            self::addToAssertionCount(1);
        }
    }
}
