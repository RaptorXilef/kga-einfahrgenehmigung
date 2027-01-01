<?php

declare(strict_types=1);

namespace App\Permit\Domain;

enum PermitTemplateType: string
{
    case STANDARD = 'standard';
    case PERMANENT = 'permanent';

    public function label(): string
    {
        return match ($this) {
            self::STANDARD => 'Ausnahmegenehmigung',
            self::PERMANENT => 'Dauereinfahrgenehmigung',
        };
    }
}
