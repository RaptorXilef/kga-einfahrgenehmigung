<?php

declare(strict_types=1);

namespace App\Tests\Unit\SharedKernel\Domain\Time;

use App\SharedKernel\Domain\Time\AppTimezone;
use PHPUnit\Framework\TestCase;

final class AppTimezoneTest extends TestCase
{
    public function testReturnsEuropeBerlinTimezone(): void
    {
        $tz = AppTimezone::default();

        self::assertSame('Europe/Berlin', $tz->getName());
    }
}
