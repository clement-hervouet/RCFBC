<?php

namespace Tests\Unit;

use App\Support\LogoCutout;
use PHPUnit\Framework\TestCase;

class LogoCutoutTest extends TestCase
{
    public function test_white_border_becomes_transparent_but_inner_white_stays(): void
    {
        // 30x30 white square, red ring from 5 to 24, white hole in the middle.
        $img = imagecreatetruecolor(30, 30);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        imagefilledrectangle($img, 5, 5, 24, 24, imagecolorallocate($img, 200, 0, 0));
        imagefilledrectangle($img, 12, 12, 17, 17, imagecolorallocate($img, 255, 255, 255));
        ob_start();
        imagepng($img);
        $png = ob_get_clean();

        $out = imagecreatefromstring(LogoCutout::make($png));

        $alpha = fn ($x, $y) => (imagecolorat($out, $x, $y) >> 24) & 0x7F;
        $this->assertSame(127, $alpha(0, 0));    // outer white removed
        $this->assertSame(0, $alpha(6, 6));      // red kept
        $this->assertSame(0, $alpha(15, 15));    // enclosed white kept
    }

    public function test_unreadable_bytes_return_null(): void
    {
        $this->assertNull(LogoCutout::make('not an image'));
    }
}
