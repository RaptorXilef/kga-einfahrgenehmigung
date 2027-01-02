<?php

declare(strict_types=1);

namespace App\Tests\Unit\Reporting\Domain;

use App\Reporting\Domain\EmailMasker;
use PHPUnit\Framework\TestCase;

final class EmailMaskerTest extends TestCase
{
    public function testMasksValidAndEdgeCaseEmails(): void
    {
        self::assertSame('-', EmailMasker::mask(null));
        self::assertSame('-', EmailMasker::mask(''));
        self::assertSame('-', EmailMasker::mask('   '));
        self::assertSame('***', EmailMasker::mask('invalid-no-at'));
        self::assertSame('***', EmailMasker::mask('@example.test'));
        self::assertSame('a***@example.test', EmailMasker::mask('anna.beispiel@example.test'));
        self::assertSame('x***@example.test', EmailMasker::mask('x@example.test'));
        self::assertSame('ü***@example.test', EmailMasker::mask('über@example.test'));
        self::assertSame('a***@example.test', EmailMasker::mask('  anna@example.test  '));
    }
}
