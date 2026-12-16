<?php

namespace Tests\Unit;

use App\Services\Bgg\GeeklistPhotoParser;
use PHPUnit\Framework\TestCase;

class GeeklistPhotoParserTest extends TestCase
{
    public function test_it_reads_each_items_gallery_photos(): void
    {
        $page = json_decode(file_get_contents(__DIR__.'/../Fixtures/listitems-page1.json'), true);

        $photos = (new GeeklistPhotoParser)->parse($page);

        $this->assertSame([1001, 1002, 9999], array_keys($photos));
        $this->assertSame([
            'https://cf.geekdo-images.com/abc__large/img/x=/fit-in/1024x1024/filters:no_upscale():strip_icc()/pic111.jpg',
            'https://cf.geekdo-images.com/abc__medium/img/x=/fit-in/1024x1024/filters:no_upscale():strip_icc()/pic112.jpg',
        ], $photos[1001], 'src only, deduplicated, BGG image hosts only');
        $this->assertSame([], $photos[1002]);
    }

    public function test_items_without_a_body_are_skipped(): void
    {
        $this->assertSame([], (new GeeklistPhotoParser)->parse(['data' => [['id' => '7']]]));
        $this->assertSame([], (new GeeklistPhotoParser)->parse([]));
    }
}
