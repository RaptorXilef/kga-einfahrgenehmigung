<?php

declare(strict_types=1);

namespace App\Contracts\Finance;

final readonly class FinanceListPageDto
{
    /**
     * @param list<FinancePermitRecordDto> $items
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $page,
        public int $perPage,
        public int $totalPages,
    ) {
    }
}
