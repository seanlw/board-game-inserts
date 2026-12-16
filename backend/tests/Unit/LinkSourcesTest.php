<?php

namespace Tests\Unit;

use App\Services\Bgg\LinkSources;
use PHPUnit\Framework\TestCase;

class LinkSourcesTest extends TestCase
{
    public function test_sources_are_recognised_by_host(): void
    {
        $this->assertSame('thingiverse', LinkSources::source('https://www.thingiverse.com/thing:1'));
        $this->assertSame('printables', LinkSources::source('https://www.prusaprinters.org/prints/1'));
        $this->assertSame('makerworld', LinkSources::source('https://makerworld.com/en/models/1'));
        $this->assertSame('other', LinkSources::source('https://example.com/model'));
    }

    public function test_only_file_pages_count_as_bgg_print_links(): void
    {
        $this->assertTrue(LinkSources::isPrintLink('https://boardgamegeek.com/filepage/1/insert'));
        $this->assertFalse(LinkSources::isPrintLink('https://boardgamegeek.com/thread/1/talk'));
    }

    public function test_shops_and_images_are_not_print_links(): void
    {
        $this->assertFalse(LinkSources::isPrintLink('https://www.amazon.com/dp/B000'));
        $this->assertFalse(LinkSources::isPrintLink('https://i.imgur.com/abc.png'));
        $this->assertTrue(LinkSources::isPrintLink('https://cults3d.com/en/3d-model/x'));
    }
}
