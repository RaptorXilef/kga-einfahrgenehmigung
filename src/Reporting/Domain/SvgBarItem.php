<?php

declare(strict_types=1);

namespace App\Reporting\Domain;

final readonly class SvgBarItem
{
    public function __construct(
        public string $label,
        public string $valueFormatted,
        public int $valueCents,
        public int $count,
        public int $x,
        public int $y,
        public int $width,
        public int $height,
        public int $labelX,
        public int $labelY,
        public bool $isZero,
        public string $ariaLabel,
    ) {
    }
}
