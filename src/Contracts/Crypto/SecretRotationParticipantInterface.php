<?php

declare(strict_types=1);

namespace App\Contracts\Crypto;

interface SecretRotationParticipantInterface
{
    public function getName(): string;

    public function dryRun(): SecretRotationParticipantReport;

    public function rotate(): SecretRotationParticipantReport;
}
