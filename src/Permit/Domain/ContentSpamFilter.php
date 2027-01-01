<?php

declare(strict_types=1);

namespace App\Permit\Domain;

final readonly class ContentSpamFilter
{
    private const string URL_SCHEME_PATTERN = '/(?:https?:\/\/|ftp:\/\/|mailto:|www\.)/i';
    private const string BARE_DOMAIN_PATTERN = '/(?<![@\p{L}0-9_-])[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.(?:com|net|org|de|eu|info|ru|xyz|top|io|co|ly|gg|me|biz|shop|site|online|click|link)(?:\/|\b)/i';
    private const string MARKUP_PATTERN = '/<[^>]*>|\[(?:url|link|a)\b[^\]]*\]/i';

    /**
     * Checks a single free-text applicant field for URLs, markup, or control characters.
     * Returns null when clean, or a non-PII reason code when rejected.
     */
    public function checkField(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $trimmed) === 1) {
            return 'spam_control_chars';
        }

        if (preg_match(self::MARKUP_PATTERN, $trimmed) === 1) {
            return 'spam_markup';
        }

        if (preg_match(self::URL_SCHEME_PATTERN, $trimmed) === 1) {
            return 'spam_url';
        }

        if (preg_match(self::BARE_DOMAIN_PATTERN, $trimmed) === 1) {
            return 'spam_url';
        }

        return null;
    }

    /**
     * Checks applicant name and optional company fields.
     * Returns null when all fields are clean, or the first non-PII reason code.
     */
    public function checkApplicantFields(string $firstName, string $lastName, ?string $company = null): ?string
    {
        foreach ([$firstName, $lastName, $company] as $field) {
            $reason = $this->checkField($field);
            if ($reason !== null) {
                return $reason;
            }
        }

        return null;
    }
}
