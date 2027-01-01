<?php

declare(strict_types=1);

namespace App\SharedKernel\Domain;

final readonly class EmailAddress implements \Stringable
{
    public const int MAX_LENGTH = 180;

    private function __construct(
        private string $value,
    ) {
    }

    public static function fromString(string $raw): self
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            throw new \InvalidArgumentException('Email address must not be empty.');
        }

        if (preg_match('/\p{C}/u', $trimmed) === 1) {
            throw new \InvalidArgumentException('Email address must not contain control characters.');
        }

        if (strlen($trimmed) > self::MAX_LENGTH) {
            throw new \InvalidArgumentException(sprintf('Email address must not exceed %d characters.', self::MAX_LENGTH));
        }

        if (filter_var($trimmed, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('Email address format is invalid.');
        }

        return new self(mb_strtolower($trimmed, 'UTF-8'));
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function domain(): string
    {
        $atPos = strrpos($this->value, '@');
        assert(is_int($atPos));

        return substr($this->value, $atPos + 1);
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
