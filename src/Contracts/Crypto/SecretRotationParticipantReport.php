<?php

declare(strict_types=1);

namespace App\Contracts\Crypto;

final readonly class SecretRotationParticipantReport
{
    /**
     * @param list<string> $errors
     */
    public function __construct(
        public string $participantName,
        public int $total,
        public int $wouldRotate,
        public int $rotated,
        public int $alreadyCurrent,
        public array $errors = [],
    ) {
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }
}
