<?php

namespace Tests\Unit;

use App\Services\Bgg\BbCode;
use PHPUnit\Framework\TestCase;

class BbCodeTest extends TestCase
{
    public function test_it_collects_links_in_every_form(): void
    {
        $result = BbCode::parse(
            "[url=https://www.printables.com/model/1]My tray[/url]\n"
            ."[url]https://www.thingiverse.com/thing:2[/url]\n"
            .'Bare: https://makerworld.com/en/models/3.'
        );

        $this->assertSame([
            ['url' => 'https://www.printables.com/model/1', 'label' => 'My tray'],
            ['url' => 'https://www.thingiverse.com/thing:2', 'label' => null],
            ['url' => 'https://makerworld.com/en/models/3', 'label' => null],
        ], $result['links']);
    }

    public function test_images_are_previews_not_links(): void
    {
        $result = BbCode::parse(
            "[IMG]https://cdn.thingiverse.com/renders/a.JPG[/IMG]\n"
            .'https://media.printables.com/media/b.png https://www.thingiverse.com/thing:1'
        );

        $this->assertSame(['https://cdn.thingiverse.com/renders/a.JPG', 'https://media.printables.com/media/b.png'], $result['images']);
        $this->assertCount(1, $result['links']);
    }

    public function test_the_same_link_written_twice_is_kept_once_with_its_label(): void
    {
        $result = BbCode::parse(
            "https://www.thingiverse.com/thing:5\n[url=http://thingiverse.com/thing:5/]The insert[/url]"
        );

        $this->assertCount(1, $result['links']);
        $this->assertSame('The insert', $result['links'][0]['label']);
    }

    public function test_plain_text_drops_markup_and_repeated_labels(): void
    {
        $result = BbCode::parse(
            "[b]Great[/b] insert [q=\"someone\"]quoted[/q]\n\n\n[url=https://x.com/a]Download[/url] it [url=https://y.com/b]https://y.com/b[/url]"
        );

        $this->assertSame("Great insert quoted\nit", $result['text']);
    }

    public function test_only_web_links_are_kept(): void
    {
        $result = BbCode::parse(
            '[url=javascript://x%0Aalert(1)]Click[/url] [url]data:text/html,hi[/url] [url=ftp://files.example.com/a.stl]ftp[/url]'
            .' [url=https://www.printables.com/model/1]Real[/url]'
        );

        $this->assertSame(['https://www.printables.com/model/1'], array_column($result['links'], 'url'));
    }

    public function test_gallery_image_ids_are_kept(): void
    {
        $result = BbCode::parse("Insert\n[imageid=9705289 large]\n[imageid=9705291]\n[ImageID=9705289 small inline]");

        $this->assertSame([9705289, 9705291], $result['image_ids']);
        $this->assertSame('Insert', $result['text']);
    }
}
