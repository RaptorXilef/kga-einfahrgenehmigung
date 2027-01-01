<?php

declare(strict_types=1);

namespace App\SharedKernel\Domain;

final readonly class MoneyCents implements \Stringable
{
    private function __construct(
        private int $cents,
    ) {
    }

    public static function fromCents(int $cents): self
    {
        if ($cents < 0) {
            throw new \InvalidArgumentException('Money amount must not be negative.');
        }

        return new self($cents);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public static function fromEuroDecimalString(string $raw): self
    {
        $cleaned = trim($raw);
        if (preg_match('/\s*EUR$/i', $cleaned) === 1) {
            $stripped = preg_replace('/\s*EUR$/i', '', $cleaned);
            $cleaned = is_string($stripped) ? trim($stripped) : '';
        }

        if ($cleaned === '') {
            throw new \InvalidArgumentException('Euro amount must not be empty.');
        }

        if (preg_match('/^([0-9]{1,3}(?:\.[0-9]{3})+),([0-9]{1,2})$/', $cleaned, $matches) === 1) {
            $eurosStr = str_replace('.', '', $matches[1]);
            $fractionStr = $matches[2];
        } elseif (preg_match('/^([0-9]+)[.,]([0-9]{1,2})$/', $cleaned, $matches) === 1) {
            $eurosStr = $matches[1];
            $fractionStr = $matches[2];
        } elseif (preg_match('/^([0-9]+)$/', $cleaned, $matches) === 1) {
            $eurosStr = $matches[1];
            $fractionStr = '00';
        } else {
            throw new \InvalidArgumentException('Invalid euro decimal string format.');
        }

        $subCents = strlen($fractionStr) === 1 ? ((int) $fractionStr) * 10 : (int) $fractionStr;
        $maxEuros = intdiv(PHP_INT_MAX - $subCents, 100);
        $eurosStripped = ltrim($eurosStr, '0');
        $eurosNormalized = $eurosStripped === '' ? '0' : $eurosStripped;
        $maxEurosStr = (string) $maxEuros;

        if (
            strlen($eurosNormalized) > strlen($maxEurosStr)
            || (strlen($eurosNormalized) === strlen($maxEurosStr) && strcmp($eurosNormalized, $maxEurosStr) > 0)
        ) {
            throw new \InvalidArgumentException('Euro amount exceeds maximum supported integer range.');
        }

        $totalCents = ((int) $eurosNormalized) * 100 + $subCents;

        return new self($totalCents);
    }

    public function cents(): int
    {
        return $this->cents;
    }

    public function add(self $other): self
    {
        if ($other->cents > PHP_INT_MAX - $this->cents) {
            throw new \InvalidArgumentException('Money addition overflow.');
        }

        return new self($this->cents + $other->cents);
    }

    public function subtract(self $other): self
    {
        if ($other->cents > $this->cents) {
            throw new \InvalidArgumentException('Money subtraction result must not be negative.');
        }

        return new self($this->cents - $other->cents);
    }

    public function applyPercentDiscount(int $percent): self
    {
        if ($percent < 0 || $percent > 100) {
            throw new \InvalidArgumentException('Discount percent must be between 0 and 100.');
        }

        $discountCents = intdiv(($this->cents * $percent) + 50, 100);

        return new self($this->cents - $discountCents);
    }

    public function toEuroFormatted(): string
    {
        $euros = intdiv($this->cents, 100);
        $remainder = $this->cents % 100;
        $euroStr = (string) $euros;
        if (strlen($euroStr) > 3) {
            $euroStr = strrev(implode('.', str_split(strrev($euroStr), 3)));
        }

        return sprintf('%s,%02d EUR', $euroStr, $remainder);
    }

    public function isZero(): bool
    {
        return $this->cents === 0;
    }

    public function isPositive(): bool
    {
        return $this->cents > 0;
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }

    public function __toString(): string
    {
        return $this->toEuroFormatted();
    }
}
