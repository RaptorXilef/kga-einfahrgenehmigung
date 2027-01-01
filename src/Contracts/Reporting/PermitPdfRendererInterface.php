<?php

declare(strict_types=1);

namespace App\Contracts\Reporting;

interface PermitPdfRendererInterface
{
    /**
     * Renders an A4 portrait PDF document and returns raw binary PDF bytes.
     */
    public function render(PermitPdfDataDto $data): string;
}
