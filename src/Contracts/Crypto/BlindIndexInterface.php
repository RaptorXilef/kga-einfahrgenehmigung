<?php

declare(strict_types=1);

namespace App\Contracts\Crypto;

interface BlindIndexInterface
{
    public function compute(string $context, string $normalizedValue): string;

    /**
     * @return list<string>
     */
    public function computeAllForLookup(string $context, string $normalizedValue): array;

    public function matches(string $context, string $normalizedValue, string $storedHash): bool;
}
