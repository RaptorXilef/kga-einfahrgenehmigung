<?php

declare(strict_types=1);

namespace App\SharedKernel\Domain;

final readonly class VoucherCode implements \Stringable
{
    public const int MIN_LENGTH = 3;
    public const int MAX_LENGTH = 50;

    private function __construct(
        private string $value,
    ) {
    }

    public static function fromString(string $raw): self
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            throw new \InvalidArgumentException('Voucher code must not be empty.');
        }

        if (preg_match('/\p{C}/u', $trimmed) === 1) {
            throw new \InvalidArgumentException('Voucher code must not contain control characters.');
        }

        $normalized = strtoupper($trimmed);
        $length = strlen($normalized);
        if ($length < self::MIN_LENGTH || $length > self::MAX_LENGTH) {
            throw new \InvalidArgumentException(sprintf('Voucher code must be between %d and %d characters long.', self::MIN_LENGTH, self::MAX_LENGTH));
        }

        if (preg_match('/^[A-Z0-9][A-Z0-9_-]*$/', $normalized) !== 1) {
            throw new \InvalidArgumentException('Voucher code contains invalid characters.');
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
