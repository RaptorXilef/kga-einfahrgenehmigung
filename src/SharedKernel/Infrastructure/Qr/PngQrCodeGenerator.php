<?php

declare(strict_types=1);

namespace App\SharedKernel\Infrastructure\Qr;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

final readonly class PngQrCodeGenerator
{
    public function generateDataUri(string $payload): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'quietzoneSize' => 4,
            'scale' => 6,
        ]);

        $rendered = (new QRCode($options))->render($payload);
        if (!is_string($rendered) || !str_starts_with($rendered, 'data:image/png;base64,')) {
            throw new \RuntimeException('QR-Code konnte nicht als PNG-Daten-URI erzeugt werden.');
        }

        return $rendered;
    }
}
