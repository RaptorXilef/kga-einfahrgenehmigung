<?php

declare(strict_types=1);

namespace App\Reporting\Domain;

final readonly class SvgBarChartView
{
    /**
     * @param list<SvgGridLine> $gridLines
     * @param list<SvgBarItem>  $bars
     */
    public function __construct(
        public string $title,
        public string $description,
        public int $viewBoxWidth,
        public int $viewBoxHeight,
        public int $plotLeft,
        public int $plotRight,
        public int $baselineY,
        public int $maxScaleCents,
        public array $gridLines,
        public array $bars,
        public bool $hasPositiveValues,
    ) {
    }
}
