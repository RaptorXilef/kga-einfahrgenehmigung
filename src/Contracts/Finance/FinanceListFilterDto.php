<?php

declare(strict_types=1);

namespace App\Contracts\Finance;

final readonly class FinanceListFilterDto
{
    public const string STATUS_UNPAID = 'unpaid';
    public const string STATUS_OVERDUE = 'overdue';
    public const string STATUS_PAID = 'paid';
    public const string STATUS_WAIVED = 'waived';
    public const string STATUS_ALL = 'all';

    /** @var list<string> */
    public const array ALLOWED_STATUSES = [
        self::STATUS_UNPAID,
        self::STATUS_OVERDUE,
        self::STATUS_PAID,
        self::STATUS_WAIVED,
        self::STATUS_ALL,
    ];

    public const int DEFAULT_PER_PAGE = 25;

    public int $page;
    public int $perPage;
    public string $status;

    public function __construct(
        public ?int $year = null,
        string $status = self::STATUS_UNPAID,
        int $page = 1,
        int $perPage = self::DEFAULT_PER_PAGE,
    ) {
        $normalizedStatus = strtolower(trim($status));
        $this->status = in_array($normalizedStatus, self::ALLOWED_STATUSES, true)
            ? $normalizedStatus
            : self::STATUS_UNPAID;
        $this->page = max(1, $page);
        $this->perPage = max(1, min(100, $perPage));
    }
}
