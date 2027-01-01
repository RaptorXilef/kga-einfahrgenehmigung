<?php

declare(strict_types=1);

namespace App\SharedKernel\Infrastructure\Security;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

interface StepUpGuardInterface
{
    public function isVerified(Request $request): bool;

    public function requireOrRedirect(Request $request, string $returnTo): ?RedirectResponse;
}
