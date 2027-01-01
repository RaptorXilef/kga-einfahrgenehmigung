<?php

declare(strict_types=1);

namespace App\Contracts\Audit;

enum AuditActorType: string
{
    case SUPERADMIN = 'superadmin';
    case STAFF = 'staff';
    case APPLICANT = 'applicant';
    case SYSTEM_CRON = 'system_cron';
    case ANONYMOUS = 'anonymous';

    public function label(): string
    {
        return match ($this) {
            self::SUPERADMIN => 'Superadmin',
            self::STAFF => 'Mitarbeitende',
            self::APPLICANT => 'Antragstellende',
            self::SYSTEM_CRON => 'System / Cron',
            self::ANONYMOUS => 'Anonym',
        };
    }
}
