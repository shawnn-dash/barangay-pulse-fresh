<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Safe handling of uploaded photos.
 *
 * The upload is never stored as the user sent it. It is decoded with GD and written again as a
 * brand-new JPEG/PNG file under a random name, which:
 *  - drops EXIF/metadata (phone photos carry GPS coordinates of where they were taken),
 *  - destroys anything hidden in the file (polyglots, appended scripts),
 *  - caps the dimensions so a tiny file cannot expand into a huge bitmap in memory.
 * Files go on the private "local" disk and are only served through policy-checked routes.
 */
class ImageStore
{
    /** Refuse images bigger than this before decoding (decompression-bomb guard). */
    public const MAX_SIDE = 6000;
    public const MAX_PIXELS = 16_000_000;

    private const TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    /** Tests can force the "no GD" path; null means "detect it". */
    public static ?bool $gdAvailable = null;

    /**
     * Re-encoding needs PHP's GD extension (off by default in some XAMPP setups). Without it the
     * upload falls back to the old behaviour: the file is still validated (real image type, size,
     * pixel dimensions by the validation rules) and stored privately under a random name, it just
     * is not re-encoded. Enable `extension=gd` in php.ini to get the full hardening.
     */
    public static function canReencode(): bool
    {
        return self::$gdAvailable ?? (function_exists('imagecreatefromstring') && function_exists('imagejpeg'));
    }

    private static function plain(UploadedFile $file, string $directory): string
    {
        return $file->store(trim($directory, '/'), 'local');
    }

    /** Re-encodes an upload (longest side limited to $maxSide) and returns the stored path. */
    public static function store(UploadedFile $file, string $directory, int $maxSide = 1600, string $field = 'photo'): string
    {
        if (! self::canReencode()) {
            return self::plain($file, $directory);
        }

        [$image, $png] = self::decode($file, $field);
        $image = self::fit($image, $maxSide);

        return self::write($image, $directory, $png);
    }

    /** Square, centre-cropped profile photo of $size pixels, stored as JPEG. */
    public static function storeAvatar(UploadedFile $file, string $directory, int $size = 320, string $field = 'photo'): string
    {
        if (! self::canReencode()) {
            return self::plain($file, $directory);
        }

        [$image] = self::decode($file, $field);

        $w = imagesx($image);
        $h = imagesy($image);
        $side = min($w, $h);
        $square = imagecreatetruecolor($size, $size);
        imagefill($square, 0, 0, imagecolorallocate($square, 255, 255, 255));
        imagecopyresampled($square, $image, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), $size, $size, $side, $side);
        imagedestroy($image);

        return self::write($square, $directory, false);
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }

    /** @return array{0: \GdImage, 1: bool} the decoded image and whether it was a PNG */
    private static function decode(UploadedFile $file, string $field): array
    {
        $info = @getimagesize($file->getRealPath());
        if ($info === false || ! in_array($info[2], self::TYPES, true)) {
            throw ValidationException::withMessages([$field => 'That file is not a supported photo (JPG, PNG or WebP).']);
        }
        if ($info[0] < 1 || $info[1] < 1 || $info[0] > self::MAX_SIDE || $info[1] > self::MAX_SIDE || $info[0] * $info[1] > self::MAX_PIXELS) {
            throw ValidationException::withMessages([$field => 'That photo is too large in pixels. Please use one under 6000 x 6000.']);
        }

        $raw = file_get_contents($file->getRealPath());
        $image = @imagecreatefromstring($raw);
        if ($image === false) {
            throw ValidationException::withMessages([$field => 'That photo could not be read. Please try another one.']);
        }

        // Phones store rotation in EXIF; apply it before the metadata is thrown away.
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $orientation = @exif_read_data($file->getRealPath())['Orientation'] ?? 1;
            $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
            if ($angle !== 0 && ($rotated = imagerotate($image, $angle, 0)) !== false) {
                $image = $rotated;
            }
        }

        return [$image, $info[2] === IMAGETYPE_PNG];
    }

    private static function fit(\GdImage $image, int $maxSide): \GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        if (max($w, $h) <= $maxSide) {
            return $image;
        }

        $scale = $maxSide / max($w, $h);
        $resized = imagescale($image, max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale)));
        imagedestroy($image);

        return $resized;
    }

    private static function write(\GdImage $image, string $directory, bool $png): string
    {
        $path = trim($directory, '/').'/'.bin2hex(random_bytes(20)).($png ? '.png' : '.jpg');

        ob_start();
        if ($png) {
            imagesavealpha($image, true);
            imagepng($image, null, 6);
        } else {
            // Flatten any transparency onto white so JPEG output never shows black.
            $flat = imagecreatetruecolor(imagesx($image), imagesy($image));
            imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
            imagecopy($flat, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
            imagejpeg($flat, null, 85);
            imagedestroy($flat);
        }
        $bytes = ob_get_clean();
        imagedestroy($image);

        Storage::disk('local')->put($path, $bytes);

        return $path;
    }
}
