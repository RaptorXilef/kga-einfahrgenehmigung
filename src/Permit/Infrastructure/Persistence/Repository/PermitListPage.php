<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Persistence\Repository;

use App\Permit\Infrastructure\Persistence\Entity\PermitEntity;

final readonly class PermitListPage
{
    /**
     * @param list<PermitEntity> $items
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $page,
        public int $perPage,
    ) {
    }

    public function totalPages(): int
    {
        if ($this->total === 0) {
            return 1;
        }

        return (int) ceil($this->total / max(1, $this->perPage));
    }
}
