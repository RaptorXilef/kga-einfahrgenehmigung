<?php

declare(strict_types=1);

namespace App\Permit\Domain;

final readonly class EmailDomainPolicy
{
    /** @var list<string> */
    public const array BUILTIN_BLOCKED_DOMAINS = [
        'mailinator.com',
        '10minutemail.com',
        'tempmail.com',
        'trashmail.com',
        'yopmail.com',
        'guerrillamail.com',
        'sharklasers.com',
        'throwawaymail.com',
    ];

    public function normalizeDomain(string $rawDomain): string
    {
        $normalized = strtolower(trim($rawDomain));
        $normalized = rtrim($normalized, '.');

        if ($normalized === '' || !str_contains($normalized, '.')) {
            throw new PermitDomainException('Email domain must contain at least one dot.');
        }

        if (preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)+$/', $normalized) !== 1) {
            throw new PermitDomainException('Email domain contains invalid characters.');
        }

        return $normalized;
    }

    /**
     * Returns exact domain followed by parent domains down to registrable 2-label root.
     * Example: "a.sub.mailinator.com" => ["a.sub.mailinator.com", "sub.mailinator.com", "mailinator.com"].
     *
     * @return list<string>
     */
    public function candidateDomains(string $rawDomain): array
    {
        $normalized = $this->normalizeDomain($rawDomain);
        $labels = explode('.', $normalized);
        $labelCount = count($labels);

        $candidates = [];
        for ($offset = 0; $offset <= $labelCount - 2; ++$offset) {
            $candidates[] = implode('.', array_slice($labels, $offset));
        }

        return $candidates;
    }

    /**
     * Evaluates whether the domain (or any parent domain) is blocked.
     * Precedence: explicit allow entry overrides synced/builtin blocklists.
     *
     * @param list<string> $allowedDomains
     * @param list<string> $blockedDomains
     */
    public function isBlocked(
        string $rawDomain,
        array $allowedDomains = [],
        array $blockedDomains = [],
    ): bool {
        $candidates = $this->candidateDomains($rawDomain);

        $allowSet = $this->toNormalizedSet($allowedDomains);
        foreach ($candidates as $candidate) {
            if (isset($allowSet[$candidate])) {
                return false;
            }
        }

        $blockSet = $this->toNormalizedSet(array_merge(self::BUILTIN_BLOCKED_DOMAINS, $blockedDomains));
        foreach ($candidates as $candidate) {
            if (isset($blockSet[$candidate])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<string> $domains
     *
     * @return array<string, true>
     */
    private function toNormalizedSet(array $domains): array
    {
        $set = [];
        foreach ($domains as $domain) {
            $trimmed = rtrim(strtolower(trim($domain)), '.');
            if ($trimmed !== '') {
                $set[$trimmed] = true;
            }
        }

        return $set;
    }
}
