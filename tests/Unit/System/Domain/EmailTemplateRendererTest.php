<?php

declare(strict_types=1);

namespace App\Tests\Unit\System\Domain;

use App\System\Domain\EmailTemplateCatalog;
use App\System\Domain\EmailTemplateDomainException;
use App\System\Domain\EmailTemplateRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmailTemplateRendererTest extends TestCase
{
    public function testRenderReplacesWhitelistedPlaceholdersInSinglePassWithoutRecursiveExpansion(): void
    {
        $catalog = new EmailTemplateCatalog();
        $definition = $catalog->get(EmailTemplateCatalog::KEY_PAYMENT_REMINDER);
        $renderer = new EmailTemplateRenderer();

        $rendered = $renderer->render(
            $definition,
            'Erinnerung {{code}} fuer {{name}}',
            "Hallo {{name}},\n\nCode: {{code}}\nOffen: {{betrag}}",
            [
                'name' => 'Max {{code}} Mustermann',
                'code' => 'ZM42AB12',
                'betrag' => '5,00 EUR',
                'unregistered' => 'should_be_ignored',
            ],
        );

        // Single-pass guarantee: "{{code}}" inside $values['name'] stays literal and is NEVER re-expanded!
        self::assertSame('Erinnerung ZM42AB12 fuer Max {{code}} Mustermann', $rendered->subject);
        self::assertSame("Hallo Max {{code}} Mustermann,\n\nCode: ZM42AB12\nOffen: 5,00 EUR", $rendered->textBody);
        self::assertSame([
            'Hallo Max {{code}} Mustermann,',
            "Code: ZM42AB12\nOffen: 5,00 EUR",
        ], $rendered->paragraphs);
    }

    public function testRenderStripsHeaderInjectionCharactersAndNullBytes(): void
    {
        $catalog = new EmailTemplateCatalog();
        $definition = $catalog->get(EmailTemplateCatalog::KEY_PAYMENT_CONFIRMED);
        $renderer = new EmailTemplateRenderer();

        $rendered = $renderer->render(
            $definition,
            '  Bestaetigung {{name}} {{code}}  ',
            "  Absatz 1\r\nZeile 2  \r\n\r\n\r\n  Absatz 2\rZeile 3 {{name}}\0  ",
            [
                'name' => "Anna\r\nBcc: evil@attacker.test\0",
                'code' => "PAY001\nX-Injected: 1",
            ],
        );

        self::assertSame('Bestaetigung AnnaBcc: evil@attacker.test PAY001X-Injected: 1', $rendered->subject);
        self::assertStringNotContainsString("\r", $rendered->subject);
        self::assertStringNotContainsString("\n", $rendered->subject);
        self::assertStringNotContainsString("\0", $rendered->subject);
        self::assertStringNotContainsString("\r", $rendered->textBody);
        self::assertStringNotContainsString("\0", $rendered->textBody);
        self::assertSame([
            "Absatz 1\nZeile 2",
            "Absatz 2\nZeile 3 Anna\nBcc: evil@attacker.test",
        ], $rendered->paragraphs);
    }

    public function testRenderMissingPlaceholderValueSubstitutesEmptyStringAndFiltersEmptyParagraphs(): void
    {
        $catalog = new EmailTemplateCatalog();
        $definition = $catalog->get(EmailTemplateCatalog::KEY_PERMIT_VERIFICATION);
        $renderer = new EmailTemplateRenderer();

        $rendered = $renderer->render(
            $definition,
            'Antrag {{vereinsname}}',
            "Erster Absatz\n\n{{rabatt_hinweis}}\n\nZweiter Absatz",
            [
                'vereinsname' => 'KGA Test',
            ],
        );

        self::assertSame('Antrag KGA Test', $rendered->subject);
        self::assertSame(['Erster Absatz', 'Zweiter Absatz'], $rendered->paragraphs);
        self::assertSame("Erster Absatz\n\nZweiter Absatz", $rendered->textBody);
    }

    #[DataProvider('forbiddenTemplateSyntaxProvider')]
    public function testValidateRejectsTwigDelimitersUnknownPlaceholdersAndMalformedBraces(
        string $subject,
        string $body,
    ): void {
        $catalog = new EmailTemplateCatalog();
        $definition = $catalog->get(EmailTemplateCatalog::KEY_PAYMENT_REMINDER);
        $renderer = new EmailTemplateRenderer();

        $this->expectException(EmailTemplateDomainException::class);
        $renderer->validate($definition, $subject, $body);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function forbiddenTemplateSyntaxProvider(): iterable
    {
        yield 'twig tag in body' => ['Gueltiger Betreff', '{% if true %}hack{% endif %}'];
        yield 'twig opening tag only' => ['Gueltiger Betreff', 'Text {% unclosed'];
        yield 'twig tag in subject' => ['Betreff {% set x = 1 %}', 'Gueltiger Text'];
        yield 'twig closing tag only' => ['Gueltiger Betreff', 'Text %} ende'];
        yield 'twig comment open' => ['Gueltiger Betreff', 'Text {# comment #}'];
        yield 'twig comment close' => ['Gueltiger Betreff', 'Text #}'];
        yield 'unknown placeholder in body' => ['Gueltiger Betreff', 'Hallo {{evil}}'];
        yield 'unknown placeholder in subject' => ['Betreff {{unknown}}', 'Hallo {{name}}'];
        yield 'expression placeholder' => ['Gueltiger Betreff', 'Ergebnis: {{ 7*7 }}'];
        yield 'spaced valid placeholder rejected' => ['Gueltiger Betreff', 'Hallo {{ name }}'];
        yield 'unclosed open braces' => ['Gueltiger Betreff', 'Hallo {{name'];
        yield 'stray closing braces' => ['Gueltiger Betreff', 'Hallo name}}'];
        yield 'nested braces' => ['Gueltiger Betreff', 'Hallo {{{name}}}'];
        yield 'triple open braces only' => ['Gueltiger Betreff', 'Hallo {{{name'];
        yield 'triple close braces only' => ['Gueltiger Betreff', 'Hallo name}}}'];
    }

    public function testValidateTrimsTokenNameInUnknownPlaceholderMessage(): void
    {
        $catalog = new EmailTemplateCatalog();
        $definition = $catalog->get(EmailTemplateCatalog::KEY_PAYMENT_REMINDER);
        $renderer = new EmailTemplateRenderer();

        $this->expectException(EmailTemplateDomainException::class);
        $this->expectExceptionMessage('"{{name}}"');

        $renderer->validate($definition, 'Gueltiger Betreff', 'Hallo {{ name }}');
    }

    public function testValidateEnforcesSubjectAndBodyBoundsAndControlCharacters(): void
    {
        $catalog = new EmailTemplateCatalog();
        $definition = $catalog->get(EmailTemplateCatalog::KEY_HISTORY_MAGIC_LINK);
        $renderer = new EmailTemplateRenderer();

        // Exact UTF-8 multibyte boundary lengths pass cleanly (200 chars = 400 bytes, 10000 chars = 20000 bytes)
        $renderer->validate(
            $definition,
            str_repeat("\u{00E4}", EmailTemplateRenderer::MAX_SUBJECT_LENGTH),
            str_repeat("\u{00E4}", EmailTemplateRenderer::MAX_BODY_LENGTH),
        );

        // CRLF normalization counts as a single LF character against MAX_BODY_LENGTH (9998 + 1 LF + 1 = 10000)
        $renderer->validate(
            $definition,
            'Valid subject',
            str_repeat('b', EmailTemplateRenderer::MAX_BODY_LENGTH - 2)."\r\nb",
        );

        // Lone CR normalization also counts as a single LF character (already 1 char) and passes
        $renderer->validate(
            $definition,
            'Valid subject',
            "Line1\rLine2",
        );

        // Blank subject fails
        try {
            $renderer->validate($definition, '   ', 'Valid body');
            self::fail('Expected EmailTemplateDomainException for empty subject.');
        } catch (EmailTemplateDomainException $e) {
            self::assertStringContainsString('Betreff', $e->getMessage());
        }

        // Subject with newline fails
        try {
            $renderer->validate($definition, "Line1\nLine2", 'Valid body');
            self::fail('Expected EmailTemplateDomainException for newline in subject.');
        } catch (EmailTemplateDomainException $e) {
            self::assertStringContainsString('Zeilenumbrueche', $e->getMessage());
        }

        // Subject with CR fails
        try {
            $renderer->validate($definition, "Line1\rLine2", 'Valid body');
            self::fail('Expected EmailTemplateDomainException for CR in subject.');
        } catch (EmailTemplateDomainException $e) {
            self::assertStringContainsString('Zeilenumbrueche', $e->getMessage());
        }

        // Subject > 200 chars fails
        try {
            $renderer->validate($definition, str_repeat('a', EmailTemplateRenderer::MAX_SUBJECT_LENGTH + 1), 'Valid body');
            self::fail('Expected EmailTemplateDomainException for overlong subject.');
        } catch (EmailTemplateDomainException $e) {
            self::assertStringContainsString('200', $e->getMessage());
        }

        // Blank body fails
        try {
            $renderer->validate($definition, 'Valid subject', " \r\n\t ");
            self::fail('Expected EmailTemplateDomainException for blank body.');
        } catch (EmailTemplateDomainException $e) {
            self::assertStringContainsString('Textinhalt', $e->getMessage());
        }

        // Body with null byte fails
        try {
            $renderer->validate($definition, 'Valid subject', "Text\0here");
            self::fail('Expected EmailTemplateDomainException for null byte in body.');
        } catch (EmailTemplateDomainException $e) {
            self::assertStringContainsString('Nullbytes', $e->getMessage());
        }

        // Body > 10000 chars fails
        try {
            $renderer->validate($definition, 'Valid subject', str_repeat('b', EmailTemplateRenderer::MAX_BODY_LENGTH + 1));
            self::fail('Expected EmailTemplateDomainException for overlong body.');
        } catch (EmailTemplateDomainException $e) {
            self::assertStringContainsString('10000', $e->getMessage());
        }
    }
}
