<?php

declare(strict_types=1);

namespace App\Contracts\Crypto;

final readonly class SecretRotationReport
{
    /**
     * @param list<SecretRotationParticipantReport> $participants
     */
    public function __construct(
        public bool $executed,
        public array $participants,
    ) {
    }

    public function hasErrors(): bool
    {
        foreach ($this->participants as $participant) {
            if ($participant->hasErrors()) {
                return true;
            }
        }

        return false;
    }

    public function totalRecords(): int
    {
        $sum = 0;
        foreach ($this->participants as $participant) {
            $sum += $participant->total;
        }

        return $sum;
    }

    public function totalWouldRotate(): int
    {
        $sum = 0;
        foreach ($this->participants as $participant) {
            $sum += $participant->wouldRotate;
        }

        return $sum;
    }

    public function totalRotated(): int
    {
        $sum = 0;
        foreach ($this->participants as $participant) {
            $sum += $participant->rotated;
        }

        return $sum;
    }

    public function totalAlreadyCurrent(): int
    {
        $sum = 0;
        foreach ($this->participants as $participant) {
            $sum += $participant->alreadyCurrent;
        }

        return $sum;
    }

    public function totalErrors(): int
    {
        $sum = 0;
        foreach ($this->participants as $participant) {
            $sum += count($participant->errors);
        }

        return $sum;
    }
}
