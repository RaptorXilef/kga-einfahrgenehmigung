<?php

declare(strict_types=1);

namespace App\Tests\Unit\System\Domain;

use App\System\Domain\EmailTemplateCatalog;
use App\System\Domain\EmailTemplateDefinition;
use App\System\Domain\EmailTemplateDomainException;
use App\System\Domain\EmailTemplateRenderer;
use PHPUnit\Framework\TestCase;

final class EmailTemplateCatalogTest extends TestCase
{
    public function testCatalogExposesAllExpectedTemplates(): void
    {
        $catalog = new EmailTemplateCatalog();
        $all = $catalog->all();

        $keys = array_map(static fn (EmailTemplateDefinition $def): string => $def->key, $all);

        self::assertSame([
            EmailTemplateCatalog::KEY_PERMIT_VERIFICATION,
            EmailTemplateCatalog::KEY_HISTORY_MAGIC_LINK,
            EmailTemplateCatalog::KEY_PAYMENT_CONFIRMED,
            EmailTemplateCatalog::KEY_PAYMENT_REMINDER,
        ], $keys);

        foreach ($keys as $key) {
            self::assertTrue($catalog->has($key));
            self::assertSame($key, $catalog->get($key)->key);
        }

        self::assertFalse($catalog->has('non_existent_template'));
    }

    public function testGetThrowsForUnknownTemplateKey(): void
    {
        $catalog = new EmailTemplateCatalog();

        $this->expectException(EmailTemplateDomainException::class);
        $this->expectExceptionMessage('Unbekannte E-Mail-Vorlage');

        $catalog->get('unknown_key');
    }

    public function testAllCatalogDefaultsValidateAndRenderCleanlyWithSampleValues(): void
    {
        $catalog = new EmailTemplateCatalog();
        $renderer = new EmailTemplateRenderer();

        foreach ($catalog->all() as $definition) {
            self::assertNotSame('', trim($definition->label));
            self::assertNotSame('', trim($definition->description));
            self::assertNotEmpty($definition->placeholders);
            self::assertStringStartsWith('Guten Tag', $definition->defaultBody);

            $sampleValues = $definition->sampleValues();
            self::assertSame($definition->allowedPlaceholderNames(), array_keys($sampleValues));
            foreach ($sampleValues as $sampleValue) {
                self::assertNotSame('', $sampleValue);
            }

            $renderer->validate($definition, $definition->defaultSubject, $definition->defaultBody);

            $rendered = $renderer->render(
                $definition,
                $definition->defaultSubject,
                $definition->defaultBody,
                $sampleValues,
            );

            self::assertNotSame('', $rendered->subject);
            self::assertNotSame('', $rendered->textBody);
            self::assertNotEmpty($rendered->paragraphs);
            self::assertStringNotContainsString('{{', $rendered->subject);
            self::assertStringNotContainsString('}}', $rendered->subject);
            self::assertStringNotContainsString('{{', $rendered->textBody);
            self::assertStringNotContainsString('}}', $rendered->textBody);
        }
    }
}
