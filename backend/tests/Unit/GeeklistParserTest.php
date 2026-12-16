<?php

namespace Tests\Unit;

use App\Services\Bgg\GeeklistParser;
use Tests\TestCase;

class GeeklistParserTest extends TestCase
{
    public function test_it_parses_entries_with_links_from_the_body_and_comments(): void
    {
        $entries = collect((new GeeklistParser)->parse($this->fixture('geeklist.xml')))->keyBy('entry.id');

        // 1003 has no links and 1004 is a game family, so both are left out.
        $this->assertSame([1001, 1002, 1005], $entries->keys()->all());

        $catan = $entries[1001];
        $this->assertSame('Catan Box Insert', $catan['entry']['title']);
        $this->assertSame('angusin', $catan['entry']['designer']);
        $this->assertSame(['https://cdn.thingiverse.com/renders/aa/preview.jpg'], $catan['entry']['image_urls']);
        $this->assertSame(2, $catan['entry']['comment_count']);
        $this->assertSame('2020-02-08 20:26:17', $catan['entry']['posted_at']->format('Y-m-d H:i:s'));
        $this->assertStringContainsString('Fits everything 😀 – including sleeved cards.', $catan['entry']['excerpt']);

        $links = collect($catan['links']);
        $this->assertSame(
            ['thingiverse', 'printables', 'makerworld', 'printables'],
            $links->pluck('source')->all(),
            'Amazon is dropped, and the comment repeating the Thingiverse link adds nothing',
        );
        $this->assertSame('Printables version', $links[1]['label']);
        $this->assertTrue($links[3]['from_comment']);
        $this->assertSame('fan', $links[3]['comment_username']);
    }

    public function test_bgg_links_only_count_when_they_are_files(): void
    {
        $entries = collect((new GeeklistParser)->parse($this->fixture('geeklist.xml')))->keyBy('entry.id');

        $this->assertSame(['https://boardgamegeek.com/filepage/12345/seafarers-stl'], array_column($entries[1005]['links'], 'url'));
        $this->assertSame('Seafarers ports', $entries[1005]['entry']['title']);
    }

    public function test_an_entry_without_text_gets_a_title_from_the_game(): void
    {
        $entries = collect((new GeeklistParser)->parse($this->fixture('geeklist.xml')))->keyBy('entry.id');

        $this->assertSame('Catan print', $entries[1002]['entry']['title']);
        $this->assertNull($entries[1002]['entry']['excerpt']);
    }
}
