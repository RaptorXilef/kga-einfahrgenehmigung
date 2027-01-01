<?php

declare(strict_types=1);

namespace App\Permit\Domain;

final readonly class HolidayEntry
{
    public function __construct(
        public \DateTimeImmutable $date,
        public string $name,
    ) {
    }
}
