<?php

declare(strict_types=1);

namespace App\Permit\Application;

final readonly class PermitLookupResult
{
    /**
     * @param list<string>            $linkedPlots
     * @param list<string>            $linkedPlates
     * @param list<PermitLookupMatch> $matches
     */
    public function __construct(
        public string $rawQuery,
        public string $mode,
        public ?string $resolvedDirection,
        public ?string $normalizedLabel,
        public ?string $validationError,
        public array $linkedPlots,
        public array $linkedPlates,
        public array $matches,
    ) {
    }

    public function hasMatches(): bool
    {
        return $this->matches !== [];
    }
}
