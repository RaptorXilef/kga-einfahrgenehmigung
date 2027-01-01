<?php

declare(strict_types=1);

namespace App\Identity\Domain;

final readonly class Username
{
    public const int MIN_LENGTH = 2;
    public const int MAX_LENGTH = 80;

    private function __construct(
        public string $value,
        public string $normalized,
    ) {
    }

    public static function fromString(string $raw): self
    {
        $trimmed = trim($raw);
        $length = mb_strlen($trimmed, 'UTF-8');

        if ($length < self::MIN_LENGTH || $length > self::MAX_LENGTH) {
            throw new IdentityInvariantException('Der Benutzername muss zwischen 2 und 80 Zeichen lang sein.');
        }

        if (preg_match('/^[\p{L}\p{N}._@-]{2,80}$/u', $trimmed) !== 1) {
            throw new IdentityInvariantException('Der Benutzername darf nur Buchstaben, Zahlen sowie ., _, @ und - enthalten.');
        }

        return new self($trimmed, self::normalize($trimmed));
    }

    public static function normalize(string $raw): string
    {
        return mb_strtolower(trim($raw), 'UTF-8');
    }
}
