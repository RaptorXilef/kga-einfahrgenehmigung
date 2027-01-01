<?php

declare(strict_types=1);

namespace App\Identity\Domain;

final readonly class RoleId
{
    private function __construct(
        public string $value,
    ) {
    }

    public static function fromString(string $raw): self
    {
        $trimmed = trim($raw);
        if (preg_match('/^[a-z0-9][a-z0-9_-]{1,63}$/', $trimmed) !== 1) {
            throw new IdentityInvariantException('Die Rollen-ID entspricht nicht dem erlaubten Format.');
        }

        return new self($trimmed);
    }

    public static function generateFromHex(string $hex): self
    {
        $normalized = strtolower(trim($hex));
        if (preg_match('/^[a-f0-9]{8,32}$/', $normalized) !== 1) {
            throw new IdentityInvariantException('Ungueltige Hex-Basis fuer eine Rollen-ID.');
        }

        return new self('role_'.$normalized);
    }
}
