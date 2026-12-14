<?php

namespace App\Services\Counseling;

use App\Models\Counselor;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

/**
 * A counselor's photo is kept as a square picture of the face area, so it
 * stays sharp in the small round avatars. The counselor picks the square
 * in the dashboard (crop_x / crop_y / crop_size, in the picture's pixels);
 * without one, a square from the middle and near the top is taken.
 */
class CounselorPhoto
{
    /** Width and height of the saved photo, in pixels. */
    public const SIZE = 400;

    /**
     * Save the square from $source (a file path) and return its path under public/.
     *
     * @param  array{x?: int|null, y?: int|null, size?: int|null}  $crop
     */
    public static function store(string $source, array $crop = []): string
    {
        $image = Image::make($source);
        if (function_exists('exif_read_data')) {
            $image->orientate();   // phone photos taken sideways
        }

        [$x, $y, $size] = self::square($image->width(), $image->height(), $crop);
        $image->crop($size, $size, $x, $y);
        $side = min(self::SIZE, $size);
        $image->resize($side, $side);

        // on white, so a transparent PNG does not turn black as a JPG
        $photo = Image::canvas($side, $side, '#ffffff')->insert($image);

        File::ensureDirectoryExists(public_path(Counselor::PHOTO_DIR), 0755);
        $path = Counselor::PHOTO_DIR.'/'.Str::random(40).'.jpg';
        $photo->save(public_path($path), 85, 'jpg');

        return $path;
    }

    /** The square to keep, inside the picture: [x, y, size]. */
    public static function square(int $width, int $height, array $crop = []): array
    {
        $most = min($width, $height);

        if (isset($crop['x'], $crop['y'], $crop['size']) && (int) $crop['size'] > 0) {
            $size = max(1, min((int) $crop['size'], $most));
            $x = max(0, min((int) $crop['x'], $width - $size));
            $y = max(0, min((int) $crop['y'], $height - $size));

            return [$x, $y, $size];
        }

        // no choice made: the widest square, centred, faces are usually near the top
        return [intdiv($width - $most, 2), (int) round(($height - $most) * 0.15), $most];
    }
}
