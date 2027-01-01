<?php

declare(strict_types=1);

namespace App\Tests\Unit\System\Domain;

use App\Contracts\Audit\AuditActorType;
use App\System\Domain\AuditLogFilter;
use PHPUnit\Framework\TestCase;

final class AuditLogFilterTest extends TestCase
{
    public function testDefaultsWhenNoQueryParamsGiven(): void
    {
        $filter = AuditLogFilter::fromQuery();

        self::assertNull($filter->action);
        self::assertNull($filter->actorType);
        self::assertNull($filter->actorRoleId);
        self::assertNull($filter->dateFrom);
        self::assertNull($filter->dateTo);
        self::assertNull($filter->search);
        self::assertFalse($filter->includeSuperadmin);
        self::assertSame(1, $filter->page);
        self::assertSame(AuditLogFilter::DEFAULT_PER_PAGE, $filter->perPage);
        self::assertSame(0, $filter->offset());
        self::assertFalse($filter->hasActiveFilters());
        self::assertSame([], $filter->toQueryParameters());
    }

    public function testNormalizesValidFilterFieldsAndBuildsQueryParameters(): void
    {
        $filter = AuditLogFilter::fromQuery(
            action: '  user.created  ',
            actorType: 'staff',
            actorRoleId: ' role_support ',
            dateFrom: '2027-01-01',
            dateTo: '2027-01-15',
            search: '  mueller ',
            includeSuperadmin: true,
            page: 3,
            perPage: 50,
        );

        self::assertSame('user.created', $filter->action);
        self::assertSame(AuditActorType::STAFF, $filter->actorType);
        self::assertSame('role_support', $filter->actorRoleId);
        self::assertSame('2027-01-01', $filter->dateFrom);
        self::assertSame('2027-01-15', $filter->dateTo);
        self::assertSame('mueller', $filter->search);
        self::assertTrue($filter->includeSuperadmin);
        self::assertSame(3, $filter->page);
        self::assertSame(50, $filter->perPage);
        self::assertSame(100, $filter->offset());
        self::assertTrue($filter->hasActiveFilters());

        self::assertSame([
            'action' => 'user.created',
            'actor_type' => 'staff',
            'actor_role_id' => 'role_support',
            'date_from' => '2027-01-01',
            'date_to' => '2027-01-15',
            'q' => 'mueller',
            'include_superadmin' => '1',
            'page' => '3',
        ], $filter->toQueryParameters());

        $pageOneParams = $filter->toQueryParameters(1);
        self::assertArrayNotHasKey('page', $pageOneParams);
        self::assertSame('2', $filter->toQueryParameters(2)['page']);
    }

    public function testClampsPagePerPageTruncatesStringsAndRejectsInvalidValues(): void
    {
        $filterLow = AuditLogFilter::fromQuery(
            action: str_repeat('a', 150),
            actorType: 'not_a_real_type',
            actorRoleId: str_repeat('r', 90),
            dateFrom: '2027-02-30',
            dateTo: 'invalid',
            search: str_repeat('s', 150),
            page: 0,
            perPage: 1,
        );

        self::assertSame(100, mb_strlen((string) $filterLow->action, 'UTF-8'));
        self::assertNull($filterLow->actorType);
        self::assertSame(64, mb_strlen((string) $filterLow->actorRoleId, 'UTF-8'));
        self::assertNull($filterLow->dateFrom);
        self::assertNull($filterLow->dateTo);
        self::assertSame(AuditLogFilter::MAX_SEARCH_LENGTH, mb_strlen((string) $filterLow->search, 'UTF-8'));
        self::assertSame(1, $filterLow->page);
        self::assertSame(AuditLogFilter::MIN_PER_PAGE, $filterLow->perPage);

        $filterHigh = AuditLogFilter::fromQuery(page: -5, perPage: 999);
        self::assertSame(1, $filterHigh->page);
        self::assertSame(AuditLogFilter::MAX_PER_PAGE, $filterHigh->perPage);
    }

    public function testSwapsInvertedDateRange(): void
    {
        $filter = AuditLogFilter::fromQuery(
            dateFrom: '2027-02-20',
            dateTo: '2027-01-10',
        );

        self::assertSame('2027-01-10', $filter->dateFrom);
        self::assertSame('2027-02-20', $filter->dateTo);
    }

    public function testHasActiveFiltersDetectsEveryIndividualCriterion(): void
    {
        self::assertTrue(AuditLogFilter::fromQuery(action: 'auth.logout')->hasActiveFilters());
        self::assertTrue(AuditLogFilter::fromQuery(actorType: 'anonymous')->hasActiveFilters());
        self::assertTrue(AuditLogFilter::fromQuery(actorRoleId: 'role_finance')->hasActiveFilters());
        self::assertTrue(AuditLogFilter::fromQuery(dateFrom: '2027-01-01')->hasActiveFilters());
        self::assertTrue(AuditLogFilter::fromQuery(dateTo: '2027-01-01')->hasActiveFilters());
        self::assertTrue(AuditLogFilter::fromQuery(search: 'test')->hasActiveFilters());
        self::assertTrue(AuditLogFilter::fromQuery(includeSuperadmin: true)->hasActiveFilters());
    }
}
