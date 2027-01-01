<?php

declare(strict_types=1);

namespace App\Reporting\Infrastructure\Pdf;

use App\Contracts\Reporting\PermitPdfDataDto;
use App\Contracts\Reporting\PermitPdfRendererInterface;
use App\SharedKernel\Infrastructure\Qr\PngQrCodeGenerator;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Environment;

final readonly class PermitPdfRenderer implements PermitPdfRendererInterface
{
    public function __construct(
        private Environment $twig,
        private PngQrCodeGenerator $qrCodeGenerator,
        #[Autowire(param: 'kernel.project_dir')]
        private string $projectDir,
    ) {
    }

    public function render(PermitPdfDataDto $data): string
    {
        $qrDataUri = $this->qrCodeGenerator->generateDataUri($data->checkUrl);
        $logoDataUri = $this->resolveLocalLogoDataUri();
        $css = $this->loadPdfCss();

        $bodyHtml = $this->twig->render('@ReportingPdf/permit-a4.html.twig', [
            'data' => $data,
            'qr_data_uri' => $qrDataUri,
            'logo_data_uri' => $logoDataUri,
        ]);

        // Style block is embedded strictly inside Dompdf HTML input (never served to browsers).
        $fullHtml = '<!DOCTYPE html><html lang="de"><head><meta charset="UTF-8">'
            .'<title>Einfahrgenehmigung '.htmlspecialchars($data->permitCode, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</title>'
            .'<style>'.$css.'</style>'
            .'</head><body>'.$bodyHtml.'</body></html>';

        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setDefaultFont('DejaVu Sans');
        $options->setChroot([
            $this->projectDir.'/src/Reporting/Infrastructure/Pdf',
            $this->projectDir.'/public/assets/img/logo',
        ]);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($fullHtml, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $output = $dompdf->output();
        if (!str_starts_with($output, '%PDF-')) {
            throw new \RuntimeException('PDF-Erzeugung lieferte keinen gueltigen PDF-Datenstrom.');
        }

        return $output;
    }

    private function loadPdfCss(): string
    {
        $cssPath = __DIR__.'/pdf-document.css';
        $css = @file_get_contents($cssPath);
        if (!is_string($css)) {
            throw new \RuntimeException('PDF-Stylesheet pdf-document.css konnte nicht geladen werden.');
        }

        return $css;
    }

    private function resolveLocalLogoDataUri(): ?string
    {
        $logoDir = $this->projectDir.'/public/assets/img/logo';
        if (!is_dir($logoDir)) {
            return null;
        }

        $pngCandidates = [
            $logoDir.'/kga.png',
            $logoDir.'/logo.png',
        ];
        foreach ($pngCandidates as $candidate) {
            if (is_file($candidate)) {
                $bytes = @file_get_contents($candidate);
                if (is_string($bytes) && $bytes !== '') {
                    return 'data:image/png;base64,'.base64_encode($bytes);
                }
            }
        }

        $webpPath = $logoDir.'/kga.webp';
        if (is_file($webpPath) && function_exists('imagecreatefromwebp') && function_exists('imagepng')) {
            $image = @imagecreatefromwebp($webpPath);
            if ($image instanceof \GdImage) {
                ob_start();
                imagealphablending($image, false);
                imagesavealpha($image, true);
                imagepng($image);
                $pngBytes = ob_get_clean();
                if (is_string($pngBytes) && $pngBytes !== '') {
                    return 'data:image/png;base64,'.base64_encode($pngBytes);
                }
            }
        }

        return null;
    }
}
