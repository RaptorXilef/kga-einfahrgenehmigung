<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Avatar;

use App\Identity\Domain\IdentityInvariantException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Uid\Uuid;

final readonly class AvatarStorageService
{
    public const array ALLOWED_SCOPES = ['user', 'role'];
    public const int MAX_FILE_BYTES = 2_097_152;
    public const int MAX_DIMENSION = 2048;
    public const int OUTPUT_SIZE = 256;

    private const array ALLOWED_MIME_TYPES = [
        'image/png',
        'image/jpeg',
        'image/webp',
    ];

    public function __construct(
        #[Autowire(param: 'app.avatar_storage_dir')]
        private string $storageDir,
    ) {
    }

    public function store(string $scope, UploadedFile $file, ?string $previousPath = null): string
    {
        if (!in_array($scope, self::ALLOWED_SCOPES, true)) {
            throw new IdentityInvariantException('Ungueltiger Avatar-Bereich.');
        }

        if (!$file->isValid()) {
            throw new IdentityInvariantException('Die Bilddatei konnte nicht hochgeladen werden.');
        }

        $size = $file->getSize();
        if ($size <= 0 || $size > self::MAX_FILE_BYTES) {
            throw new IdentityInvariantException('Die Bilddatei darf maximal 2 MB gross sein.');
        }

        $originalExt = strtolower($file->getClientOriginalExtension());
        if ($originalExt === 'svg' || $originalExt === 'svgz') {
            throw new IdentityInvariantException('SVG-Dateien sind aus Sicherheitsgruenden nicht erlaubt. Bitte PNG, JPG oder WebP verwenden.');
        }

        $tmpPath = $file->getPathname();
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($tmpPath);
        if (!is_string($detectedMime) || !in_array($detectedMime, self::ALLOWED_MIME_TYPES, true)) {
            throw new IdentityInvariantException('Es sind nur gueltige Rasterbilder im Format PNG, JPG oder WebP erlaubt.');
        }

        $imageInfo = @getimagesize($tmpPath);
        if ($imageInfo === false) {
            throw new IdentityInvariantException('Die hochgeladene Datei ist kein gueltiges Rasterbild.');
        }

        $width = $imageInfo[0];
        $height = $imageInfo[1];
        $imageType = $imageInfo[2];

        if ($width < 1 || $height < 1 || $width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
            throw new IdentityInvariantException('Das Bild ueberschreitet die maximal erlaubte Aufloesung von 2048 x 2048 Pixeln.');
        }

        $source = match ($imageType) {
            IMAGETYPE_PNG => @imagecreatefrompng($tmpPath),
            IMAGETYPE_JPEG => @imagecreatefromjpeg($tmpPath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmpPath) : false,
            default => false,
        };

        if (!$source instanceof \GdImage) {
            throw new IdentityInvariantException('Das Rasterbild konnte nicht verarbeitet werden.');
        }

        $canvas = imagecreatetruecolor(self::OUTPUT_SIZE, self::OUTPUT_SIZE);
        if (!$canvas instanceof \GdImage) {
            throw new IdentityInvariantException('Bildpuffer konnte nicht erstellt werden.');
        }

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        if ($transparent !== false) {
            imagefilledrectangle($canvas, 0, 0, self::OUTPUT_SIZE, self::OUTPUT_SIZE, $transparent);
        }

        $cropSize = min($width, $height);
        $srcX = intdiv($width - $cropSize, 2);
        $srcY = intdiv($height - $cropSize, 2);

        $resampled = imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            $srcX,
            $srcY,
            self::OUTPUT_SIZE,
            self::OUTPUT_SIZE,
            $cropSize,
            $cropSize,
        );
        unset($source);

        if (!$resampled) {
            throw new IdentityInvariantException('Das Bild konnte nicht skaliert werden.');
        }

        $scopeDir = rtrim($this->storageDir, '/\\').'/'.$scope;
        if (!is_dir($scopeDir) && !@mkdir($scopeDir, 0775, true) && !is_dir($scopeDir)) {
            throw new IdentityInvariantException('Avatar-Speicherverzeichnis konnte nicht erstellt werden.');
        }

        $useWebp = function_exists('imagewebp');
        $extension = $useWebp ? 'webp' : 'png';
        $filename = Uuid::v4()->toRfc4122().'.'.$extension;
        $targetPath = $scopeDir.'/'.$filename;

        $written = $useWebp ? @imagewebp($canvas, $targetPath, 82) : @imagepng($canvas, $targetPath, 6);
        unset($canvas);

        if (!$written || !is_file($targetPath)) {
            throw new IdentityInvariantException('Der verarbeitete Avatar konnte nicht gespeichert werden.');
        }

        if ($previousPath !== null && $previousPath !== '') {
            $this->delete($previousPath);
        }

        return $scope.'/'.$filename;
    }

    public function delete(?string $relativePath): void
    {
        $absolutePath = $this->resolveAbsolutePath($relativePath);
        if ($absolutePath !== null) {
            @unlink($absolutePath);
        }
    }

    public function resolveAbsolutePath(?string $relativePath): ?string
    {
        if ($relativePath === null || preg_match('#^(user|role)/[a-f0-9-]{36}\.(webp|png)$#', $relativePath) !== 1) {
            return null;
        }

        $fullPath = rtrim($this->storageDir, '/\\').'/'.$relativePath;

        return is_file($fullPath) ? $fullPath : null;
    }

    public function detectContentType(string $absolutePath): string
    {
        return str_ends_with($absolutePath, '.webp') ? 'image/webp' : 'image/png';
    }
}
