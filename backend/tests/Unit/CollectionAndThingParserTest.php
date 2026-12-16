<?php

namespace Tests\Unit;

use App\Services\Bgg\CollectionParser;
use App\Services\Bgg\ThingParser;
use Tests\TestCase;

class CollectionAndThingParserTest extends TestCase
{
    public function test_collection_items_are_merged_and_unflagged_ones_dropped(): void
    {
        $items = (new CollectionParser)->parse($this->fixture('collection-base.xml'), 'boardgame');

        $this->assertSame([13, 555], array_keys($items));

        $catan = $items[13];
        $this->assertTrue($catan['item']['own']);
        $this->assertTrue($catan['item']['for_trade'], 'flags from the second copy are kept');
        $this->assertSame(12, $catan['item']['num_plays']);
        $this->assertSame(7.0, $catan['item']['user_rating']);
        $this->assertSame(624, $catan['game']['rank']);
        $this->assertSame(7.09, $catan['game']['rating']);
        $this->assertSame(120, $catan['game']['playing_time']);

        $this->assertSame('2024-05-06 07:08:09', $catan['item']['bgg_modified_at'], 'the latest change of either copy');

        $this->assertTrue($items[555]['item']['wishlist']);
        $this->assertSame('2019-03-04 05:06:07', $items[555]['item']['bgg_modified_at']);
        $this->assertNull($items[555]['game']['rank']);
        $this->assertNull($items[555]['game']['rating']);
    }

    public function test_things_carry_weight_and_base_games(): void
    {
        $things = (new ThingParser)->parse($this->fixture('things.xml'));

        $this->assertSame('Catan: Cities & Knights', $things[926]['name']);
        $this->assertSame('boardgameexpansion', $things[926]['type']);
        $this->assertSame([13], $things[926]['base_game_ids']);
        $this->assertSame(2.72, $things[926]['weight']);
        $this->assertNull($things[926]['rank']);

        $this->assertNull($things[13]['base_game_ids'], 'outbound expansion links are not base games');
        $this->assertSame(624, $things[13]['rank']);
    }
}
