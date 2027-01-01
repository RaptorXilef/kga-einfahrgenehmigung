<?php

declare(strict_types=1);

namespace App\Permit\Domain;

use App\SharedKernel\Domain\ClockInterface;

final readonly class ProofOfWorkChallenge
{
    public const int MIN_DIFFICULTY = 1;
    public const int MAX_DIFFICULTY = 24;
    public const int DEFAULT_TTL_SECONDS = 900;

    public function __construct(
        private ClockInterface $clock,
        private string $signingKey,
    ) {
        if (trim($this->signingKey) === '') {
            throw new PermitDomainException('Proof-of-work signing key must not be empty.');
        }
    }

    /**
     * @return array{salt: string, expiresAt: int, difficulty: int, challenge: string}
     */
    public function issue(
        int $difficulty,
        int $ttlSeconds = self::DEFAULT_TTL_SECONDS,
        ?\DateTimeImmutable $now = null,
    ): array {
        if ($difficulty < self::MIN_DIFFICULTY || $difficulty > self::MAX_DIFFICULTY) {
            throw new PermitDomainException(sprintf('Proof-of-work difficulty must be between %d and %d.', self::MIN_DIFFICULTY, self::MAX_DIFFICULTY));
        }

        if ($ttlSeconds < 1) {
            throw new PermitDomainException('Proof-of-work TTL must be at least 1 second.');
        }

        $salt = bin2hex(random_bytes(16));
        $expiresAt = ($now ?? $this->clock->now())->getTimestamp() + $ttlSeconds;
        $payload = sprintf('%s|%d|%d', $salt, $expiresAt, $difficulty);
        $signature = $this->sign($payload);

        return [
            'salt' => $salt,
            'expiresAt' => $expiresAt,
            'difficulty' => $difficulty,
            'challenge' => sprintf('%s|%s', $payload, $signature),
        ];
    }

    /**
     * Verifies HMAC signature, expiry, required difficulty, and SHA-256 leading zero bits.
     * Returns null when valid, or a non-PII reason code when rejected.
     */
    public function verify(
        ?string $challenge,
        ?string $nonce,
        int $requiredDifficulty,
        ?\DateTimeImmutable $now = null,
    ): ?string {
        if ($challenge === null || trim($challenge) === '' || $nonce === null || trim($nonce) === '') {
            return 'missing_pow';
        }

        $trimmedChallenge = trim($challenge);
        $trimmedNonce = trim($nonce);
        if (strlen($trimmedNonce) > 64) {
            return 'malformed_pow';
        }

        $parts = explode('|', $trimmedChallenge);
        if (count($parts) !== 4) {
            return 'malformed_pow';
        }

        [$salt, $expiresAtRaw, $difficultyRaw, $signature] = $parts;
        if (
            preg_match('/^[a-f0-9]{32}$/', $salt) !== 1
            || preg_match('/^[0-9]{1,12}$/', $expiresAtRaw) !== 1
            || preg_match('/^[0-9]{1,2}$/', $difficultyRaw) !== 1
            || preg_match('/^[a-f0-9]{64}$/', $signature) !== 1
        ) {
            return 'malformed_pow';
        }

        $payload = sprintf('%s|%s|%s', $salt, $expiresAtRaw, $difficultyRaw);
        if (!hash_equals($this->sign($payload), $signature)) {
            return 'invalid_pow_signature';
        }

        $difficulty = (int) $difficultyRaw;
        if ($difficulty < $requiredDifficulty || $difficulty < self::MIN_DIFFICULTY || $difficulty > self::MAX_DIFFICULTY) {
            return 'insufficient_pow_difficulty';
        }

        $expiresAt = (int) $expiresAtRaw;
        $currentTimestamp = ($now ?? $this->clock->now())->getTimestamp();
        if ($currentTimestamp > $expiresAt) {
            return 'pow_expired';
        }

        $digest = hash('sha256', sprintf('%s:%s', $salt, $trimmedNonce), true);
        if (self::countLeadingZeroBits($digest) < $difficulty) {
            return 'invalid_pow_solution';
        }

        return null;
    }

    public function replayKey(string $challenge): string
    {
        return 'pow_used_'.hash('sha256', trim($challenge));
    }

    public static function countLeadingZeroBits(string $binaryHash): int
    {
        $zeroBits = 0;
        $length = strlen($binaryHash);

        for ($i = 0; $i < $length; ++$i) {
            $byte = ord($binaryHash[$i]);
            if ($byte === 0) {
                $zeroBits += 8;
                continue;
            }

            for ($bit = 7; $bit >= 0; --$bit) {
                if (($byte & (1 << $bit)) !== 0) {
                    return $zeroBits;
                }
                ++$zeroBits;
            }
        }

        return $zeroBits;
    }

    /**
     * Deterministic iterative solver for verification and automated tests.
     */
    public static function solve(string $salt, int $difficulty, int $maxIterations = 2_000_000): string
    {
        if ($difficulty < self::MIN_DIFFICULTY || $difficulty > self::MAX_DIFFICULTY) {
            throw new PermitDomainException(sprintf('Proof-of-work difficulty must be between %d and %d.', self::MIN_DIFFICULTY, self::MAX_DIFFICULTY));
        }

        for ($nonce = 0; $nonce < $maxIterations; ++$nonce) {
            $candidate = (string) $nonce;
            $digest = hash('sha256', sprintf('%s:%s', $salt, $candidate), true);
            if (self::countLeadingZeroBits($digest) >= $difficulty) {
                return $candidate;
            }
        }

        throw new PermitDomainException('Could not solve proof-of-work challenge within max iterations.');
    }

    private function sign(string $payload): string
    {
        return hash_hmac('sha256', 'kga-pow:'.$payload, $this->signingKey);
    }
}
