<?php

declare(strict_types=1);

namespace App\Permit\Domain;

use App\SharedKernel\Domain\PermitCode;

/**
 * Isolated, removable LegacyCompat verifier for printed/historic board HMAC links
 * (`GET /check?code=...&token=...`). Safe to remove once legacy links are retired.
 */
final readonly class LegacyBoardHmacVerifier
{
    public function __construct(
        private bool $enabled,
        private string $secret,
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->enabled && $this->secret !== '';
    }

    public function verify(PermitCode $permitCode, ?string $token): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        if ($token === null) {
            return false;
        }

        $normalizedToken = strtolower(trim($token));
        if ($normalizedToken === '' || preg_match('/^[a-f0-9]{64}$/', $normalizedToken) !== 1) {
            return false;
        }

        $expected = hash_hmac('sha256', $permitCode->value(), $this->secret);

        return hash_equals($expected, $normalizedToken);
    }

    public function computeToken(PermitCode $permitCode): string
    {
        if (!$this->isEnabled()) {
            throw new PermitDomainException('Legacy board HMAC verification is disabled.');
        }

        return hash_hmac('sha256', $permitCode->value(), $this->secret);
    }
}
