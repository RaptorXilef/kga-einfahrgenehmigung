<?php

declare(strict_types=1);

namespace App\Permit\Domain;

enum PermitLifecycleState: string
{
    case ACTIVE = 'active';
    case ARCHIVED = 'archived';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Aktiv',
            self::ARCHIVED => 'Archiviert',
            self::CANCELLED => 'Storniert',
        };
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    public function isArchived(): bool
    {
        return $this === self::ARCHIVED;
    }

    public function isCancelled(): bool
    {
        return $this === self::CANCELLED;
    }
}
