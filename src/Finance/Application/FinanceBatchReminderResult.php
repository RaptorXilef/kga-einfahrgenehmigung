<?php

declare(strict_types=1);

namespace App\Finance\Application;

final readonly class FinanceBatchReminderResult
{
    public function __construct(
        public int $sentCount,
        public int $skippedCount,
    ) {
    }
}
