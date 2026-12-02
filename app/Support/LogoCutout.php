<?php

namespace App\Support;

/**
 * Removes the plain white background many FFBB logos are delivered with,
 * by making near-white pixels connected to the image border transparent.
 * White areas inside the logo itself are kept.
 */
class LogoCutout
{
    /** Channel value above which a pixel counts as background white. */
    public const THRESHOLD = 235;

    /** PNG bytes with a transparent background, or null if GD can't read the image. */
    public static function make(string $bytes): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $src = @imagecreatefromstring($bytes);
        if ($src === false) {
            return null;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $img = imagecreatetruecolor($w, $h);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagecopy($img, $src, 0, 0, 0, 0, $w, $h);
        imagedestroy($src);

        $transparent = imagecolorallocatealpha($img, 255, 255, 255, 127);
        $seen = [];
        $queue = [];

        for ($x = 0; $x < $w; $x++) {
            $queue[] = [$x, 0];
            $queue[] = [$x, $h - 1];
        }
        for ($y = 0; $y < $h; $y++) {
            $queue[] = [0, $y];
            $queue[] = [$w - 1, $y];
        }

        while ($queue) {
            [$x, $y] = array_pop($queue);
            $key = $y * $w + $x;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $c = imagecolorat($img, $x, $y);
            $alpha = ($c >> 24) & 0x7F;
            $isBackground = $alpha > 100 || (
                (($c >> 16) & 0xFF) >= self::THRESHOLD
                && (($c >> 8) & 0xFF) >= self::THRESHOLD
                && ($c & 0xFF) >= self::THRESHOLD
            );
            if (! $isBackground) {
                continue;
            }

            imagesetpixel($img, $x, $y, $transparent);

            if ($x > 0) $queue[] = [$x - 1, $y];
            if ($x < $w - 1) $queue[] = [$x + 1, $y];
            if ($y > 0) $queue[] = [$x, $y - 1];
            if ($y < $h - 1) $queue[] = [$x, $y + 1];
        }

        ob_start();
        imagepng($img);
        imagedestroy($img);

        return ob_get_clean() ?: null;
    }
}
