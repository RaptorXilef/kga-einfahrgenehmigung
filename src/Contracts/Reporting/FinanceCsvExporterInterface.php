<?php

declare(strict_types=1);

namespace App\Contracts\Reporting;

use App\Contracts\Finance\FinancePermitRecordDto;

interface FinanceCsvExporterInterface
{
    public const string SCOPE_PAID = 'paid';
    public const string SCOPE_UNPAID = 'unpaid';
    public const string SCOPE_ALL = 'all';

    /** @var list<string> */
    public const array ALLOWED_SCOPES = [
        self::SCOPE_PAID,
        self::SCOPE_UNPAID,
        self::SCOPE_ALL,
    ];

    /**
     * @param list<FinancePermitRecordDto> $records
     */
    public function export(array $records, int $year, string $scope, bool $canViewEmails): string;

    public function buildFilename(int $year, string $scope): string;
}
