<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Achica y recodifica imágenes con GD (incluido en PHP, sin paquetes, D-18).
 * - Corrige la rotación de las fotos de celular (EXIF).
 * - Mantiene la proporción y nunca agranda.
 * - Guarda en WebP (o JPG/PNG si el servidor no tiene WebP). Al recodificar
 *   se pierden los datos EXIF (ubicación, modelo de celular…).
 */
class ImageResizer
{
    /** Guarda un archivo subido y devuelve la ruta en el disco `public`. */
    public function storeUpload(UploadedFile $file, string $directory, string $name, int $maxWidth, int $maxHeight): string
    {
        return $this->store($this->load($file->getRealPath()), $directory, $name, $maxWidth, $maxHeight);
    }

    /** Guarda una imagen GD ya creada (la usa el seeder de desarrollo). */
    public function store(GdImage $image, string $directory, string $name, int $maxWidth, int $maxHeight): string
    {
        $resized = $this->resize($image, $maxWidth, $maxHeight);

        [$data, $extension] = $this->encode($resized);

        $path = trim($directory, '/').'/'.$name.'-'.Str::lower(Str::random(10)).'.'.$extension;
        Storage::disk('public')->put($path, $data);

        return $path;
    }

    private function load(string $path): GdImage
    {
        $type = @getimagesize($path)[2] ?? null;

        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };

        if (! $image instanceof GdImage) {
            throw new RuntimeException('No se pudo leer la imagen.');
        }

        return $type === IMAGETYPE_JPEG ? $this->fixOrientation($image, $path) : $image;
    }

    private function fixOrientation(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);

        $angle = match ($orientation) {
            3 => 180,
            6 => 270, // imagerotate gira en sentido antihorario
            8 => 90,
            default => 0,
        };

        return $angle ? (imagerotate($image, $angle, 0) ?: $image) : $image;
    }

    private function resize(GdImage $image, int $maxWidth, int $maxHeight): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxWidth / $width, $maxHeight / $height);

        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $canvas;
    }

    /** @return array{0: string, 1: string} contenido y extensión */
    private function encode(GdImage $image): array
    {
        ob_start();

        if (function_exists('imagewebp')) {
            imagewebp($image, null, 80);
            $extension = 'webp';
        } else {
            imagepng($image, null, 8); // conserva la transparencia del logo
            $extension = 'png';
        }

        return [(string) ob_get_clean(), $extension];
    }
}
