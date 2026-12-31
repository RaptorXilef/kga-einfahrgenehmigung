<?php

declare(strict_types=1);

namespace App\SharedKernel\Domain\Time;

final class AppTimezone
{
    public const string DEFAULT_NAME = 'Europe/Berlin';

    public static function default(): \DateTimeZone
    {
        return new \DateTimeZone(self::DEFAULT_NAME);
    }
}
