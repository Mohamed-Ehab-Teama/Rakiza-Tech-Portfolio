<?php

namespace Tests\Unit;

use App\Support\ImageOptimizer;
use GdImage;
use PHPUnit\Framework\TestCase;

/**
 * Uploaded covers and screenshots are made web-sized before they are saved
 * (App\Support\ImageOptimizer).
 */
class ImageOptimizerTest extends TestCase
{
    /** @var list<string> temporary files to delete after each test */
    private array $files = [];

    protected function tearDown(): void
    {
        array_map('unlink', array_filter($this->files, 'is_file'));
        parent::tearDown();
    }

    public function test_a_large_photo_like_screenshot_becomes_a_1600_px_jpeg(): void
    {
        $source = $this->save($this->detailed(2000, 1250), 'png');

        $bytes = (new ImageOptimizer)->optimize($source);

        [$width, $height, $type] = getimagesizefromstring($bytes);
        $this->assertSame([1600, 1000, IMAGETYPE_JPEG], [$width, $height, $type]);
        $this->assertLessThan(filesize($source) / 2, strlen($bytes));
    }

    public function test_a_large_flat_graphic_stays_png_because_that_is_smaller(): void
    {
        $bytes = (new ImageOptimizer)->optimize($this->save($this->stripes(3200, 2000), 'png'));

        [$width, $height, $type] = getimagesizefromstring($bytes);
        $this->assertSame([1600, 1000, IMAGETYPE_PNG], [$width, $height, $type]);
    }

    public function test_a_photo_like_png_that_fits_is_still_converted_when_much_smaller(): void
    {
        $bytes = (new ImageOptimizer)->optimize($this->save($this->detailed(1200, 750), 'png'));

        [$width, $height, $type] = getimagesizefromstring($bytes);
        $this->assertSame([1200, 750, IMAGETYPE_JPEG], [$width, $height, $type]);
    }

    public function test_an_image_that_fits_and_cannot_get_smaller_is_kept_as_it_is(): void
    {
        // Already saved with the strongest PNG compression: nothing left to gain.
        $this->assertNull((new ImageOptimizer)->optimize($this->save($this->stripes(800, 500), 'png', pngLevel: 9)));
    }

    public function test_transparent_parts_become_white_not_black(): void
    {
        $image = imagecreatetruecolor(2000, 1000);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));

        $result = imagecreatefromstring((new ImageOptimizer)->optimize($this->save($image, 'png')));

        $pixel = imagecolorsforindex($result, imagecolorat($result, 10, 10));
        $this->assertGreaterThan(245, min($pixel['red'], $pixel['green'], $pixel['blue']));
    }

    public function test_phone_photos_are_turned_the_right_way_up(): void
    {
        if (! function_exists('exif_read_data')) {
            $this->markTestSkipped('The exif PHP extension is not installed.');
        }

        // A landscape photo whose EXIF data says "turn 90° clockwise to view" (Orientation 6).
        $source = $this->withOrientation($this->save($this->stripes(3400, 1700), 'jpeg'), 6);

        [$width, $height] = getimagesizefromstring((new ImageOptimizer)->optimize($source));

        $this->assertSame([1600, 3200], [$width, $height]);   // portrait now, then scaled
    }

    public function test_files_that_are_not_images_are_left_alone(): void
    {
        $this->assertNull((new ImageOptimizer)->optimize($this->tempFile('not an image')));
    }

    public function test_images_too_big_to_process_are_left_alone(): void
    {
        // Only a PNG header saying 5000 × 5000 px (25 MP): it is never decoded.
        $ihdr = 'IHDR'.pack('NNCCCCC', 5000, 5000, 8, 2, 0, 0, 0);
        $png = "\x89PNG\r\n\x1a\n".pack('N', 13).$ihdr.pack('N', crc32($ihdr));

        $this->assertNull((new ImageOptimizer)->optimize($this->tempFile($png)));
    }

    // ---------------------------------------------------------------- helpers

    /**
     * Random pixels: like the fine detail of a photo, PNG compresses it badly
     * and JPEG well. Built as a 24-bit BMP ($width must be a multiple of 4).
     */
    private function detailed(int $width, int $height): GdImage
    {
        $pixels = random_bytes($width * $height * 3);
        $header = 'BM'.pack('VvvV', 54 + strlen($pixels), 0, 0, 54)
            .pack('VVVvvVVVVVV', 40, $width, $height, 1, 24, 0, strlen($pixels), 2835, 2835, 0, 0);

        return imagecreatefromstring($header.$pixels);
    }

    /** A few flat colors, like a logo or a simple chart: PNG compresses it well. */
    private function stripes(int $width, int $height): GdImage
    {
        $image = imagecreatetruecolor($width, $height);
        for ($x = 0; $x < $width; $x += 80) {
            imagefilledrectangle($image, $x, 0, $x + 79, $height, imagecolorallocate($image, ($x / 80 % 2) * 200, 90, 160));
        }

        return $image;
    }

    private function save(GdImage $image, string $type, int $pngLevel = -1): string
    {
        $path = $this->tempFile('');
        $type === 'png' ? imagepng($image, $path, $pngLevel) : imagejpeg($image, $path, 90);

        return $path;
    }

    /** Put an EXIF block with this Orientation value at the start of a JPEG file. */
    private function withOrientation(string $path, int $orientation): string
    {
        // TIFF header (little-endian) + one entry: tag 0x0112 Orientation, type SHORT, 1 value.
        $tiff = "II*\0".pack('V', 8).pack('v', 1).pack('vvVvv', 0x0112, 3, 1, $orientation, 0).pack('V', 0);
        $exif = "Exif\0\0".$tiff;
        $jpeg = file_get_contents($path);

        file_put_contents($path, "\xFF\xD8\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2));

        return $path;
    }

    private function tempFile(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'rakiza-img');
        file_put_contents($path, $contents);
        $this->files[] = $path;

        return $path;
    }
}
