<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Domain;

use App\Identity\Domain\Base32Codec;
use App\Identity\Domain\IdentityInvariantException;
use PHPUnit\Framework\TestCase;

final class Base32CodecTest extends TestCase
{
    public function testEncodesAndDecodesRfc4648Vectors(): void
    {
        $vectors = [
            '' => '',
            'f' => 'MY',
            'fo' => 'MZXQ',
            'foo' => 'MZXW6',
            'foob' => 'MZXW6YQ',
            'fooba' => 'MZXW6YTB',
            'foobar' => 'MZXW6YTBOI',
        ];

        foreach ($vectors as $plain => $expectedBase32) {
            self::assertSame($expectedBase32, Base32Codec::encode($plain));
            self::assertSame($plain, Base32Codec::decode($expectedBase32));
        }
    }

    public function testDecodeNormalizesCaseSpacesHyphensAndPadding(): void
    {
        self::assertSame('foobar', Base32Codec::decode('mzxw-6ytb oi======'));
        self::assertSame('', Base32Codec::decode('  ====  '));
    }

    public function testDecodeRejectsInvalidCharacters(): void
    {
        $this->expectException(IdentityInvariantException::class);
        Base32Codec::decode('MZXW6!89');
    }
}
