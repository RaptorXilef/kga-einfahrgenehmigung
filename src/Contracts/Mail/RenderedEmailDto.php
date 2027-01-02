<?php

declare(strict_types=1);

namespace App\Contracts\Mail;

final readonly class RenderedEmailDto
{
    /**
     * @param list<string> $paragraphs
     */
    public function __construct(
        public string $subject,
        public string $textBody,
        public array $paragraphs,
    ) {
    }
}
