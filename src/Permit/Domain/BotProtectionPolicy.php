<?php

declare(strict_types=1);

namespace App\Permit\Domain;

use App\SharedKernel\Domain\ClockInterface;

final readonly class BotProtectionPolicy
{
    public const int DEFAULT_MAX_AGE_SECONDS = 7200;

    public function __construct(
        private ClockInterface $clock,
        private string $signingKey,
        private int $minSubmitSeconds = 3,
        private int $maxAgeSeconds = self::DEFAULT_MAX_AGE_SECONDS,
    ) {
        if (trim($this->signingKey) === '') {
            throw new PermitDomainException('Bot protection signing key must not be empty.');
        }

        if ($this->minSubmitSeconds < 0) {
            throw new PermitDomainException('Minimum submit seconds must not be negative.');
        }

        if ($this->maxAgeSeconds <= $this->minSubmitSeconds) {
            throw new PermitDomainException('Maximum token age must exceed minimum submit seconds.');
        }
    }

    public function isHoneypotTriggered(?string $honeypotValue): bool
    {
        return $honeypotValue !== null && trim($honeypotValue) !== '';
    }

    public function issueFormToken(?\DateTimeImmutable $now = null): string
    {
        $issuedAt = ($now ?? $this->clock->now())->getTimestamp();
        $nonce = bin2hex(random_bytes(8));
        $signature = $this->sign($issuedAt, $nonce);

        return sprintf('%d.%s.%s', $issuedAt, $nonce, $signature);
    }

    /**
     * Verifies the signed form timestamp token.
     * Returns null when valid, or a non-PII reason code when rejected.
     */
    public function verifyFormToken(?string $token, ?\DateTimeImmutable $now = null): ?string
    {
        if ($token === null || trim($token) === '') {
            return 'missing_bot_token';
        }

        $parts = explode('.', trim($token));
        if (count($parts) !== 3) {
            return 'malformed_bot_token';
        }

        [$issuedAtRaw, $nonce, $signature] = $parts;
        if (preg_match('/^[0-9]{1,12}$/', $issuedAtRaw) !== 1 || preg_match('/^[a-f0-9]{16}$/', $nonce) !== 1 || preg_match('/^[a-f0-9]{64}$/', $signature) !== 1) {
            return 'malformed_bot_token';
        }

        $issuedAt = (int) $issuedAtRaw;
        $expectedSignature = $this->sign($issuedAt, $nonce);
        if (!hash_equals($expectedSignature, $signature)) {
            return 'invalid_bot_token';
        }

        $currentTimestamp = ($now ?? $this->clock->now())->getTimestamp();
        $elapsed = $currentTimestamp - $issuedAt;

        if ($elapsed < 0 || $elapsed > $this->maxAgeSeconds) {
            return 'expired_bot_token';
        }

        if ($elapsed < $this->minSubmitSeconds) {
            return 'min_submit_time';
        }

        return null;
    }

    public function minSubmitSeconds(): int
    {
        return $this->minSubmitSeconds;
    }

    private function sign(int $issuedAt, string $nonce): string
    {
        return hash_hmac('sha256', sprintf('kga-bot-token:%d:%s', $issuedAt, $nonce), $this->signingKey);
    }
}
