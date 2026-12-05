<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Makes uploaded screenshots light enough for the web before they are saved.
 *
 * Project covers and website screenshots are never shown wider than about
 * 1600 px, but people often upload 3000+ px PNG screenshots of several MB.
 * This step:
 *   1. turns phone photos the right way up (EXIF orientation);
 *   2. scales images wider than MAX_WIDTH down to MAX_WIDTH;
 *   3. saves them as JPEG or PNG, whichever file is smaller (screenshots and
 *      photos → JPEG, flat graphics → PNG). Both work in every browser and
 *      link preview — a project's cover is also its share image.
 *
 * The original file is saved untouched when this would not help (an image
 * that already fits and would not get at least 10% smaller) or is not
 * possible (no GD, an unreadable or very large image), so an upload never
 * fails because of this step. Transparent parts become white.
 *
 * Used by Admin\ResourceController::storeImage().
 */
class ImageOptimizer
{
    /** The widest the site ever shows a cover or screenshot (px). */
    public const MAX_WIDTH = 1600;

    /** JPEG quality (0–100). 82 keeps text in screenshots crisp. */
    public const QUALITY = 82;

    /** Bigger images would need too much memory to process (about 4 bytes per pixel). */
    public const MAX_PIXELS = 16_000_000;

    /** Save the upload into $directory on the public disk and return its path. */
    public function store(UploadedFile $file, string $directory): string
    {
        $bytes = $this->optimize((string) $file->getRealPath());

        if ($bytes === null) {
            return $file->store($directory, 'public');
        }

        $extension = str_starts_with($bytes, "\x89PNG") ? 'png' : 'jpg';
        $path = trim($directory, '/').'/'.Str::random(40).'.'.$extension;
        Storage::disk('public')->put($path, $bytes);

        return $path;
    }

    /** The optimized image (JPEG or PNG bytes), or null when the original should be kept. */
    public function optimize(string $source): ?string
    {
        $info = @getimagesize($source);
        if (! $info || ! function_exists('imagejpeg') || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }

        $image = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG => @imagecreatefrompng($source),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false,
            default => false,
        };
        if (! $image) {
            return null;
        }

        if ($info[2] === IMAGETYPE_JPEG) {
            $image = $this->turnUpright($image, $source);
        }

        $resized = imagesx($image) > self::MAX_WIDTH;
        $canvas = $this->onWhite($image, $resized ? self::MAX_WIDTH : imagesx($image));

        $jpeg = $this->capture(fn () => imagejpeg($canvas, null, self::QUALITY));
        $png = $this->capture(fn () => imagepng($canvas, null, 9));
        $smallest = strlen($png) < strlen($jpeg) ? $png : $jpeg;

        // An image that already fits is only replaced when that saves at least 10%.
        if (! $resized && strlen($smallest) > 0.9 * filesize($source)) {
            return null;
        }

        return $smallest;
    }

    /** Phone photos say in their EXIF data which way is up; apply that to the pixels. */
    private function turnUpright(GdImage $image, string $source): GdImage
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($source) : false;

        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,   // turn 90° clockwise
            8 => 90,    // turn 90° counter-clockwise
            default => 0,
        };

        return $angle !== 0 ? (imagerotate($image, $angle, 0) ?: $image) : $image;
    }

    /** A copy $width px wide (same proportions) on a white background. */
    private function onWhite(GdImage $image, int $width): GdImage
    {
        $height = max(1, (int) round(imagesy($image) * $width / imagesx($image)));

        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $canvas;
    }

    /** The bytes an image function writes, e.g. imagejpeg($image, null). */
    private function capture(callable $write): string
    {
        ob_start();
        $write();

        return (string) ob_get_clean();
    }
}
