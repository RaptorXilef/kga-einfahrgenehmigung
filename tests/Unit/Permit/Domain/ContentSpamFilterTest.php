<?php

declare(strict_types=1);

namespace App\Tests\Unit\Permit\Domain;

use App\Permit\Domain\ContentSpamFilter;
use PHPUnit\Framework\TestCase;

final class ContentSpamFilterTest extends TestCase
{
    public function testAllowsCleanNamesAndCompanyNames(): void
    {
        $filter = new ContentSpamFilter();

        self::assertNull($filter->checkField(null));
        self::assertNull($filter->checkField(''));
        self::assertNull($filter->checkField('   '));
        self::assertNull($filter->checkField("\x0B"));
        self::assertNull($filter->checkApplicantFields('Max', 'Mustermann', 'Baustoffhandel Mueller & Co. GmbH'));
        self::assertNull($filter->checkApplicantFields('Anna-Lena', 'von der Heide', 'Gartenbau St. Georg'));
    }

    public function testRejectsUrlsMarkupAndControlCharacters(): void
    {
        $filter = new ContentSpamFilter();

        self::assertSame('spam_url', $filter->checkField('Besuche https://spam.example jetzt'));
        self::assertSame('spam_url', $filter->checkField('http://evil.invalid'));
        self::assertSame('spam_url', $filter->checkField('www.werbung-spam.de'));
        self::assertSame('spam_url', $filter->checkField('bit.ly/free-cash'));
        self::assertSame('spam_url', $filter->checkField('mailto:spam@example.com'));
        self::assertSame('spam_markup', $filter->checkField('<script>alert(1)</script>'));
        self::assertSame('spam_markup', $filter->checkField('[url=https://x.test]click[/url]'));
        self::assertSame('spam_control_chars', $filter->checkField("Max\x00Mustermann"));

        self::assertSame('spam_url', $filter->checkApplicantFields('Max', 'Mustermann', 'https://spam-company.com'));
        self::assertSame('spam_markup', $filter->checkApplicantFields('<b>Bot</b>', 'Tester', null));
    }
}
