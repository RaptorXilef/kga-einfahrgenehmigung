<?php

declare(strict_types=1);

namespace App\Contracts\Mail;

interface EmailTemplateRendererInterface
{
    /**
     * Renders a named transactional email template using whitelisted plain-text placeholder substitution.
     *
     * @param array<string, string> $placeholders
     */
    public function render(string $templateKey, array $placeholders): RenderedEmailDto;
}
