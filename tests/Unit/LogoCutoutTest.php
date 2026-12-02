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

        // Square output, logo cropped and scaled to fill it.
        $this->assertSame(LogoCutout::SIZE, imagesx($out));
        $this->assertSame(LogoCutout::SIZE, imagesy($out));

        $alpha = fn ($x, $y) => (imagecolorat($out, $x, $y) >> 24) & 0x7F;
        $mid = intdiv(LogoCutout::SIZE, 2);
        $this->assertSame(127, $alpha(0, 0));                          // padding is transparent
        $this->assertSame(0, $alpha(LogoCutout::PADDING + 10, $mid));  // red ring reaches the edge
        $this->assertSame(0, $alpha($mid, $mid));                      // enclosed white kept
    }

    public function test_small_logo_on_wide_white_canvas_is_enlarged(): void
    {
        // Tiny 10x10 logo in the middle of a 200x100 white rectangle.
        $img = imagecreatetruecolor(200, 100);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        imagefilledrectangle($img, 95, 45, 104, 54, imagecolorallocate($img, 0, 0, 200));
        ob_start();
        imagepng($img);
        $out = imagecreatefromstring(LogoCutout::make(ob_get_clean()));

        $alpha = fn ($x, $y) => (imagecolorat($out, $x, $y) >> 24) & 0x7F;
        $this->assertSame(0, $alpha(LogoCutout::PADDING + 2, LogoCutout::PADDING + 2));
        $this->assertSame(127, $alpha(2, 2));
    }

    public function test_unreadable_bytes_return_null(): void
    {
        $this->assertNull(LogoCutout::make('not an image'));
    }
}
