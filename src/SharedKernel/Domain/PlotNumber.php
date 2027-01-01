<?php

declare(strict_types=1);

namespace App\SharedKernel\Domain;

final readonly class PlotNumber implements \Stringable
{
    public const int DEFAULT_MAX_PLOT_NUMBER = 9999;
    public const int MAX_LENGTH = 16;

    private function __construct(
        private string $display,
        private string $normalized,
        private string $legacyPadded4,
    ) {
    }

    public static function fromString(string $raw, int $maxPlotNumber = self::DEFAULT_MAX_PLOT_NUMBER): self
    {
        if ($maxPlotNumber < 1) {
            throw new \InvalidArgumentException('Max plot number must be at least 1.');
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            throw new \InvalidArgumentException('Plot number must not be empty.');
        }

        if (preg_match('/\p{C}/u', $trimmed) === 1) {
            throw new \InvalidArgumentException('Plot number must not contain control characters.');
        }

        if (strlen($trimmed) > self::MAX_LENGTH) {
            throw new \InvalidArgumentException(sprintf('Plot number must not exceed %d characters.', self::MAX_LENGTH));
        }

        if (preg_match('/^([0-9]+)$/', $trimmed, $matches) === 1) {
            $numeric = self::parsePositiveInt($matches[1], $maxPlotNumber);
            $canonical = (string) $numeric;

            return new self(
                $canonical,
                $canonical,
                str_pad($canonical, 4, '0', STR_PAD_LEFT),
            );
        }

        if (preg_match('/^([0-9]+)([A-Za-z])$/', $trimmed, $matches) === 1) {
            $numeric = self::parsePositiveInt($matches[1], $maxPlotNumber);
            $suffix = strtolower($matches[2]);
            $canonical = $numeric.$suffix;

            return new self($canonical, $canonical, $canonical);
        }

        if (preg_match('/^([0-9]+)\/([0-9]+)$/', $trimmed, $matches) === 1) {
            $numeric = self::parsePositiveInt($matches[1], $maxPlotNumber);
            $subPlot = self::parsePositiveInt($matches[2], 999);
            $canonical = $numeric.'/'.$subPlot;

            return new self($canonical, $canonical, $canonical);
        }

        throw new \InvalidArgumentException('Plot number format is invalid.');
    }

    public static function fromInt(int $number, int $maxPlotNumber = self::DEFAULT_MAX_PLOT_NUMBER): self
    {
        if ($maxPlotNumber < 1) {
            throw new \InvalidArgumentException('Max plot number must be at least 1.');
        }

        if ($number < 1 || $number > $maxPlotNumber) {
            throw new \InvalidArgumentException(sprintf('Plot number must be between 1 and %d.', $maxPlotNumber));
        }

        $canonical = (string) $number;

        return new self(
            $canonical,
            $canonical,
            str_pad($canonical, 4, '0', STR_PAD_LEFT),
        );
    }

    public function toDisplay(): string
    {
        return $this->display;
    }

    public function toNormalized(): string
    {
        return $this->normalized;
    }

    public function toLegacyPadded4(): string
    {
        return $this->legacyPadded4;
    }

    public function equals(self $other): bool
    {
        return $this->normalized === $other->normalized;
    }

    public function __toString(): string
    {
        return $this->display;
    }

    private static function parsePositiveInt(string $digits, int $max): int
    {
        $stripped = ltrim($digits, '0');
        if ($stripped === '') {
            throw new \InvalidArgumentException(sprintf('Plot number must be between 1 and %d.', $max));
        }

        $maxStr = (string) $max;
        if (strlen($stripped) > strlen($maxStr) || (strlen($stripped) === strlen($maxStr) && strcmp($stripped, $maxStr) > 0)) {
            throw new \InvalidArgumentException(sprintf('Plot number must be between 1 and %d.', $max));
        }

        return (int) $stripped;
    }
}
