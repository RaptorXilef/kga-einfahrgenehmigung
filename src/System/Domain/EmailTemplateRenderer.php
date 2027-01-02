<?php

declare(strict_types=1);

namespace App\System\Domain;

final class EmailTemplateRenderer
{
    public const int MAX_SUBJECT_LENGTH = 200;
    public const int MAX_BODY_LENGTH = 10000;

    public function validate(
        EmailTemplateDefinition $definition,
        string $subjectTemplate,
        string $bodyTemplate,
    ): void {
        if (preg_match('/[\r\n\0]/', $subjectTemplate) === 1) {
            throw new EmailTemplateDomainException('Der Betreff darf keine Zeilenumbrueche oder Steuerzeichen enthalten.');
        }

        $trimmedSubject = trim($subjectTemplate);
        if ($trimmedSubject === '') {
            throw new EmailTemplateDomainException('Der Betreff darf nicht leer sein.');
        }

        if (mb_strlen($trimmedSubject, 'UTF-8') > self::MAX_SUBJECT_LENGTH) {
            throw new EmailTemplateDomainException(sprintf('Der Betreff darf hoechstens %d Zeichen lang sein.', self::MAX_SUBJECT_LENGTH));
        }

        if (str_contains($bodyTemplate, "\0")) {
            throw new EmailTemplateDomainException('Der Textinhalt darf keine Nullbytes enthalten.');
        }

        $normalizedBody = trim(str_replace(["\r\n", "\r"], "\n", $bodyTemplate));
        if ($normalizedBody === '') {
            throw new EmailTemplateDomainException('Der Textinhalt darf nicht leer sein.');
        }

        if (mb_strlen($normalizedBody, 'UTF-8') > self::MAX_BODY_LENGTH) {
            throw new EmailTemplateDomainException(sprintf('Der Textinhalt darf hoechstens %d Zeichen lang sein.', self::MAX_BODY_LENGTH));
        }

        $allowedNames = $definition->allowedPlaceholderNames();
        $this->assertSafeTemplateText($trimmedSubject, $allowedNames);
        $this->assertSafeTemplateText($normalizedBody, $allowedNames);
    }

    /**
     * Single-pass whitelisted placeholder substitution (zero SSTI, zero recursive expansion, zero header injection).
     *
     * @param array<string, string> $values
     */
    public function render(
        EmailTemplateDefinition $definition,
        string $subjectTemplate,
        string $bodyTemplate,
        array $values,
    ): RenderedEmailContent {
        $replacements = [];
        foreach ($definition->allowedPlaceholderNames() as $name) {
            $replacements['{{'.$name.'}}'] = str_replace("\0", '', $values[$name] ?? '');
        }

        $renderedSubject = strtr($subjectTemplate, $replacements);
        $safeSubject = trim(str_replace(["\r", "\n", "\0"], '', $renderedSubject));

        $renderedBody = strtr($bodyTemplate, $replacements);
        $normalizedBody = str_replace(["\r\n", "\r", "\0"], ["\n", "\n", ''], $renderedBody);

        $rawBlocks = preg_split('/\n{2,}/', trim($normalizedBody));
        $paragraphs = [];
        if (is_array($rawBlocks)) {
            foreach ($rawBlocks as $block) {
                $trimmedBlock = trim($block);
                if ($trimmedBlock !== '') {
                    $paragraphs[] = $trimmedBlock;
                }
            }
        }

        $textBody = implode("\n\n", $paragraphs);

        return new RenderedEmailContent(
            subject: $safeSubject,
            textBody: $textBody,
            paragraphs: $paragraphs,
        );
    }

    /**
     * @param list<string> $allowedNames
     */
    private function assertSafeTemplateText(string $text, array $allowedNames): void
    {
        foreach (['{%', '%}', '{#', '#}'] as $forbiddenDelimiter) {
            if (str_contains($text, $forbiddenDelimiter)) {
                throw new EmailTemplateDomainException('Template-Steuerzeichen ({%, %}, {# oder #}) sind aus Sicherheitsgruenden nicht erlaubt.');
            }
        }

        if (str_contains($text, '{{{') || str_contains($text, '}}}')) {
            throw new EmailTemplateDomainException('Unvollstaendige oder verschachtelte Platzhalter-Klammern ("{{" / "}}") sind nicht erlaubt.');
        }

        $matches = [];
        preg_match_all('/\{\{([^{}]*)\}\}/', $text, $matches);
        foreach ($matches[1] as $rawToken) {
            if (!in_array($rawToken, $allowedNames, true)) {
                throw new EmailTemplateDomainException(sprintf('Unbekannter oder nicht erlaubter Platzhalter "{{%s}}".', trim($rawToken)));
            }
        }

        $withoutTokens = preg_replace('/\{\{[^{}]*\}\}/', '', $text) ?? $text;
        if (str_contains($withoutTokens, '{{') || str_contains($withoutTokens, '}}')) {
            throw new EmailTemplateDomainException('Unvollstaendige oder verschachtelte Platzhalter-Klammern ("{{" / "}}") sind nicht erlaubt.');
        }
    }
}
