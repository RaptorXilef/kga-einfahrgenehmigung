<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\AntiSpam;

final readonly class DisposableDomainSyncReport
{
    public function __construct(
        public int $added,
        public int $updated,
        public int $removed,
        public int $preservedManual,
        public int $totalFeedDomains,
    ) {
    }
}
