<?php

declare(strict_types=1);

namespace App\Reporting\Domain;

final readonly class SvgGridLine
{
    public function __construct(
        public int $y,
        public string $label,
    ) {
    }
}
