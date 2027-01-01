<?php

declare(strict_types=1);

namespace App\System\Domain;

use App\Contracts\Audit\AuditActorType;

final readonly class AuditLogFilter
{
    public const int DEFAULT_PER_PAGE = 25;
    public const int MIN_PER_PAGE = 10;
    public const int MAX_PER_PAGE = 100;
    public const int MAX_SEARCH_LENGTH = 100;

    public function __construct(
        public ?string $action = null,
        public ?AuditActorType $actorType = null,
        public ?string $actorRoleId = null,
        public ?string $dateFrom = null,
        public ?string $dateTo = null,
        public ?string $search = null,
        public bool $includeSuperadmin = false,
        public int $page = 1,
        public int $perPage = self::DEFAULT_PER_PAGE,
    ) {
    }

    public static function fromQuery(
        string $action = '',
        string $actorType = '',
        string $actorRoleId = '',
        string $dateFrom = '',
        string $dateTo = '',
        string $search = '',
        bool $includeSuperadmin = false,
        int $page = 1,
        int $perPage = self::DEFAULT_PER_PAGE,
    ): self {
        $normalizedAction = self::normalizeOptional($action, 100);
        $normalizedRoleId = self::normalizeOptional($actorRoleId, 64);
        $normalizedSearch = self::normalizeOptional($search, self::MAX_SEARCH_LENGTH);
        $resolvedActorType = AuditActorType::tryFrom(trim($actorType));

        $validFrom = self::normalizeIsoDate($dateFrom);
        $validTo = self::normalizeIsoDate($dateTo);
        if ($validFrom !== null && $validTo !== null && $validFrom > $validTo) {
            [$validFrom, $validTo] = [$validTo, $validFrom];
        }

        $clampedPage = max(1, $page);
        $clampedPerPage = max(self::MIN_PER_PAGE, min(self::MAX_PER_PAGE, $perPage));

        return new self(
            action: $normalizedAction,
            actorType: $resolvedActorType,
            actorRoleId: $normalizedRoleId,
            dateFrom: $validFrom,
            dateTo: $validTo,
            search: $normalizedSearch,
            includeSuperadmin: $includeSuperadmin,
            page: $clampedPage,
            perPage: $clampedPerPage,
        );
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function hasActiveFilters(): bool
    {
        return $this->action !== null
            || $this->actorType !== null
            || $this->actorRoleId !== null
            || $this->dateFrom !== null
            || $this->dateTo !== null
            || $this->search !== null
            || $this->includeSuperadmin;
    }

    /**
     * @return array<string, string>
     */
    public function toQueryParameters(?int $overridePage = null): array
    {
        $params = [];

        if ($this->action !== null) {
            $params['action'] = $this->action;
        }
        if ($this->actorType !== null) {
            $params['actor_type'] = $this->actorType->value;
        }
        if ($this->actorRoleId !== null) {
            $params['actor_role_id'] = $this->actorRoleId;
        }
        if ($this->dateFrom !== null) {
            $params['date_from'] = $this->dateFrom;
        }
        if ($this->dateTo !== null) {
            $params['date_to'] = $this->dateTo;
        }
        if ($this->search !== null) {
            $params['q'] = $this->search;
        }
        if ($this->includeSuperadmin) {
            $params['include_superadmin'] = '1';
        }

        $targetPage = $overridePage ?? $this->page;
        if ($targetPage > 1) {
            $params['page'] = (string) $targetPage;
        }

        return $params;
    }

    private static function normalizeOptional(string $value, int $maxLength): ?string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        return mb_substr($trimmed, 0, $maxLength, 'UTF-8');
    }

    private static function normalizeIsoDate(string $value): ?string
    {
        $trimmed = trim($value);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $trimmed, $matches) !== 1) {
            return null;
        }

        $year = (int) $matches[1];
        $month = (int) $matches[2];
        $day = (int) $matches[3];
        if (!checkdate($month, $day, $year)) {
            return null;
        }

        return $trimmed;
    }
}
