<?php

declare(strict_types=1);

namespace App\System\Domain;

final readonly class RenderedEmailContent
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
