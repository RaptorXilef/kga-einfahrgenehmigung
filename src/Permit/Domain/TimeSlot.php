<?php

declare(strict_types=1);

namespace App\Permit\Domain;

final readonly class TimeSlot
{
    private const string TIME_PATTERN = '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/';

    public function __construct(
        public string $start,
        public string $end,
    ) {
        if (preg_match(self::TIME_PATTERN, $this->start) !== 1 || preg_match(self::TIME_PATTERN, $this->end) !== 1) {
            throw new PermitDomainException('Time slot boundaries must use HH:MM 24-hour format.');
        }

        if ($this->start >= $this->end) {
            throw new PermitDomainException('Time slot start must be strictly before end.');
        }
    }

    public function contains(string $hhmm): bool
    {
        return $hhmm >= $this->start && $hhmm <= $this->end;
    }

    public function toDisplay(): string
    {
        return sprintf('%s - %s Uhr', $this->start, $this->end);
    }
}
