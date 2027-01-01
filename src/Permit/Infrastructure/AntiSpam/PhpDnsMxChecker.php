<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\AntiSpam;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class PhpDnsMxChecker implements DnsMxCheckerInterface
{
    private const int TTL_VALID_SECONDS = 21600;
    private const int TTL_INVALID_SECONDS = 3600;

    /** @var (\Closure(string, int): (list<array<string, mixed>>|false))|null */
    private ?\Closure $dnsLookup;

    /**
     * @param (\Closure(string, int): (list<array<string, mixed>>|false))|null $dnsLookup
     */
    public function __construct(
        #[Autowire(service: 'cache.app')]
        private CacheItemPoolInterface $cachePool,
        #[Autowire(param: 'app.dns_mx_check_enabled')]
        private bool $enabled = true,
        ?\Closure $dnsLookup = null,
    ) {
        $this->dnsLookup = $dnsLookup;
    }

    public function hasValidMailHost(string $domain): bool
    {
        if (!$this->enabled) {
            return true;
        }

        $normalized = rtrim(strtolower(trim($domain)), '.');
        if ($normalized === '') {
            return false;
        }

        $cacheKey = 'permit_dns_mx_'.hash('sha256', $normalized);
        $item = $this->cachePool->getItem($cacheKey);
        if ($item->isHit()) {
            return (bool) $item->get();
        }

        $result = $this->probeDomain($normalized);
        $item->set($result);
        $item->expiresAfter($result ? self::TTL_VALID_SECONDS : self::TTL_INVALID_SECONDS);
        $this->cachePool->save($item);

        return $result;
    }

    private function probeDomain(string $domain): bool
    {
        $mxRecords = $this->queryDns($domain, DNS_MX);

        // Fail-safe on transient DNS errors: never block legitimate applicants during DNS outages.
        if ($mxRecords === false) {
            return true;
        }

        if ($mxRecords !== []) {
            $hasValidTarget = false;
            foreach ($mxRecords as $record) {
                $target = isset($record['target']) && is_string($record['target'])
                    ? trim($record['target'])
                    : '';

                // RFC 7505 Null-MX ("0 .") explicitly declares the domain does not accept mail.
                if ($target === '' || $target === '.') {
                    return false;
                }

                $hasValidTarget = true;
            }

            return $hasValidTarget;
        }

        // RFC 5321 implicit MX fallback: A / AAAA record allows mail delivery when no MX exists.
        $addressRecords = $this->queryDns($domain, DNS_A | DNS_AAAA);
        if ($addressRecords === false) {
            return true;
        }

        return $addressRecords !== [];
    }

    /**
     * @return list<array<string, mixed>>|false
     */
    private function queryDns(string $domain, int $type): array|false
    {
        if ($this->dnsLookup !== null) {
            return ($this->dnsLookup)($domain, $type);
        }

        try {
            /** @var list<array<string, mixed>>|false $records */
            $records = @dns_get_record($domain, $type);

            return $records;
        } catch (\Throwable) {
            return false;
        }
    }
}
