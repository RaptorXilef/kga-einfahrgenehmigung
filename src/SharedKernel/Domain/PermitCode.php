<?php

declare(strict_types=1);

namespace App\SharedKernel\Domain;

final readonly class PermitCode implements \Stringable
{
    public const int MAX_LENGTH = 50;

    private function __construct(
        private string $value,
    ) {
    }

    public static function fromString(string $raw): self
    {
        $normalized = strtoupper(trim($raw));
        if ($normalized === '') {
            throw new \InvalidArgumentException('Permit code must not be empty.');
        }

        if (strlen($normalized) > self::MAX_LENGTH) {
            throw new \InvalidArgumentException(sprintf('Permit code must not exceed %d characters.', self::MAX_LENGTH));
        }

        return new self($normalized);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
