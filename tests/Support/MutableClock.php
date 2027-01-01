<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Domain\Time\AppTimezone;

final class MutableClock implements ClockInterface
{
    private static ?\DateTimeImmutable $fixedNow = null;

    public function setNow(?\DateTimeImmutable $now): void
    {
        self::$fixedNow = $now;
    }

    public function reset(): void
    {
        self::$fixedNow = null;
    }

    public function today(): \DateTimeImmutable
    {
        if (self::$fixedNow !== null) {
            return self::$fixedNow->setTime(0, 0, 0);
        }

        return new \DateTimeImmutable('today', AppTimezone::default());
    }

    public function now(): \DateTimeImmutable
    {
        if (self::$fixedNow !== null) {
            return self::$fixedNow;
        }

        return new \DateTimeImmutable('now', AppTimezone::default());
    }
}
