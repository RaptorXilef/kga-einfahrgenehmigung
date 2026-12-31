<?php

declare(strict_types=1);

namespace App\SharedKernel\Infrastructure\Time;

use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Domain\Time\AppTimezone;

final readonly class SystemClock implements ClockInterface
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', AppTimezone::default());
    }

    public function today(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('today', AppTimezone::default());
    }
}
