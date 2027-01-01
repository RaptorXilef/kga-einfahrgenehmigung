<?php

declare(strict_types=1);

namespace App\Tests\Unit\Voucher\Domain;

use App\SharedKernel\Domain\VoucherCode;
use App\Voucher\Domain\VoucherCodeGenerator;
use App\Voucher\Domain\VoucherDomainException;
use PHPUnit\Framework\TestCase;

final class VoucherCodeGeneratorTest extends TestCase
{
    private VoucherCodeGenerator $generator;

    protected function setUp(): void
    {
        $this->generator = new VoucherCodeGenerator();
    }

    public function testGeneratesUnambiguousUppercaseCodeWithDefaultAndCustomPrefix(): void
    {
        $defaultCode = $this->generator->generate();
        self::assertMatchesRegularExpression('/^V-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}$/', $defaultCode->value());

        $customCode = $this->generator->generate('  kga-sommer_ ');
        self::assertMatchesRegularExpression('/^KGA-SOMMER-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}$/', $customCode->value());

        $blankPrefix = $this->generator->generate('   ');
        self::assertMatchesRegularExpression('/^V-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}$/', $blankPrefix->value());
    }

    public function testGeneratesUniqueBatchWithinLimits(): void
    {
        $codes = $this->generator->generateBatch(10, 'AKTION', ['AKTION-AAAA-BBBB']);
        self::assertCount(10, $codes);

        $uniqueValues = [];
        foreach ($codes as $code) {
            self::assertMatchesRegularExpression('/^AKTION-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}$/', $code->value());
            self::assertNotSame('AKTION-AAAA-BBBB', $code->value());
            $uniqueValues[$code->value()] = true;
        }
        self::assertCount(10, $uniqueValues);

        // Max batch size 50 works
        $maxBatch = $this->generator->generateBatch(VoucherCodeGenerator::MAX_BATCH_SIZE, 'MAX');
        self::assertCount(50, $maxBatch);
    }

    public function testRejectsInvalidBatchCountsAndPrefixes(): void
    {
        $invalidCases = [
            'count 0' => fn (): array => $this->generator->generateBatch(0),
            'count 51' => fn (): array => $this->generator->generateBatch(51),
            'prefix too long' => fn (): VoucherCode => $this->generator->generate(str_repeat('A', 21)),
            'prefix only dashes' => fn (): VoucherCode => $this->generator->generate('---'),
            'prefix invalid chars' => fn (): VoucherCode => $this->generator->generate('KGA!@#'),
        ];

        foreach ($invalidCases as $label => $callback) {
            try {
                $callback();
                self::fail(sprintf('Expected VoucherDomainException for case "%s".', $label));
            } catch (VoucherDomainException $e) {
                self::assertNotSame('', $e->getMessage());
            }
        }
    }
}
