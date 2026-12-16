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
        $this->assertTrue(LinkSources::isPrintLink('https://cults3d.com/en/3d-model/game/x'));
    }

    public function test_only_design_pages_count_on_the_print_sites(): void
    {
        foreach ([
            'https://www.thingiverse.com/thing:2938586',
            'https://www.thingiverse.com/thing%3A3213968',
            'https://www.thingiverse.com/nogardtla/collections/eldritch-horror',
            'https://www.printables.com/model/1950357-wingspan',
            'https://www.printables.com/de/model/123',
            'https://www.prusaprinters.org/prints/4567-insert',
            'https://www.printables.com/@DrFeelgood/collections/665401',
            'https://makerworld.com/en/models/3077430',
            'https://makerworld.com/en/collections/37417899-gunsen-upgrade-set',
            'https://cults3d.com/en/3d-model/game/wingspan-pocket-organizer-insert',
            'https://cults3d.com/de/modell-3d/spiel/dune-insert',
            'https://cults3d.com/:2333144',
            'https://thangs.com/m/1677028',
            'https://www.myminifactory.com/object/3d-print-insert-1234',
            'https://www.tinkercad.com/things/abc123-insert',
            'https://github.com/fzerorubigd/mosaic-insert/releases',
            'https://www.cgtrader.com/free-3d-print-models/games/board-games/catan-insert',
            'https://www.nexprint.com/en/models/G1956618',
        ] as $url) {
            $this->assertTrue(LinkSources::isPrintLink($url), $url);
        }

        foreach ([
            'https://www.thingiverse.com/make:617530',
            'http://www.thingiverse.com/3E8/designs',
            'https://www.prusaprinters.org/color-print/',
            'https://www.printables.com/@js500',
            'https://www.printables.com/@tjdesign/models',
            'https://cults3d.com/en/users/someone/3d-models',
            'https://www.myminifactory.com/users/meepleforge',
            'https://www.shapeways.com/shops/FarOffGames',
            // Shops selling files or prints.
            'https://www.shapeways.com/product/ABC123/insert',
            'https://www.etsy.com/listing/1274263603/player-dashboard',
            'https://meepleforge.etsy.com/listing/1',
            'https://www.boardgamemeta.com/products/wingspan-pocket-organizer-insert-digital-files',
            'http://gozu.zone/?product=zombicide-first-player-token',
            'https://www.cgtrader.com/3d-print-models/games/board-games/catan-insert',
            'https://www.tinkercad.com/#/dashboard?type=all&collection=projects&id=9jwJYjSdWCx',
            'https://www.youtube.com/watch?v=IYRurPB4WA0',
            'https://youtu.be/KV2AjyowXX4',
            'https://github.com/prusa3d/PrusaSlicer/releases/tag/version_2.6.1-rc1',
            'https://github.com/dppdppd/The-Boardgame-Insert-Toolkit',
            'http://secrethitler.com/',
            'https://www.reddit.com/r/boardgames/comments/7874q6/x/',
            'https://discord.gg/DDDJTK2QN6',
            'https://www.prusa3d.com/prusaslicer/',
        ] as $url) {
            $this->assertFalse(LinkSources::isPrintLink($url), $url);
        }
    }
}
