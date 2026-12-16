<?php

namespace Tests\Feature;

use App\Jobs\SyncGeeklistPhotos;
use App\Models\GeeklistEntry;
use App\Services\GeeklistPhotoSyncer;
use App\Services\GeeklistSyncer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class GeeklistPhotoSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        app(GeeklistSyncer::class)->import($this->fixture('geeklist.xml'));
    }

    public function test_an_import_queues_a_photo_sync(): void
    {
        Queue::assertPushedOn('background', SyncGeeklistPhotos::class);
    }

    public function test_it_walks_every_page_and_stores_photos_without_sending_the_token(): void
    {
        Http::fake([
            'api.geekdo.com/api/listitem?listid=186909&page=1' => Http::response($this->fixture('listitems-page1.json')),
            'api.geekdo.com/api/listitem?listid=186909&page=2' => Http::response($this->fixture('listitems-page2.json')),
        ]);

        $stats = app(GeeklistPhotoSyncer::class)->sync();

        $this->assertSame(['pages' => 2, 'entries' => 3, 'withPhotos' => 2, 'failedPages' => 0], $stats);
        $this->assertCount(2, GeeklistEntry::find(1001)->photo_urls);
        $this->assertSame([], GeeklistEntry::find(1002)->photo_urls);
        $this->assertStringEndsWith('pic131.jpg', GeeklistEntry::find(1005)->photo_urls[0]);
        Http::assertSentCount(2);
        Http::assertNotSent(fn (Request $request) => $request->hasHeader('Authorization'));
    }

    public function test_photos_follow_the_posts_own_pictures_in_the_api(): void
    {
        GeeklistEntry::whereKey(1001)->update([
            'image_urls' => json_encode(['https://i.imgur.com/a.jpg']),
            'photo_urls' => json_encode(['https://cf.geekdo-images.com/p/pic1.jpg', 'https://i.imgur.com/a.jpg']),
        ]);

        $this->assertSame(
            ['https://i.imgur.com/a.jpg', 'https://cf.geekdo-images.com/p/pic1.jpg'],
            GeeklistEntry::find(1001)->toApi()['imageUrls'],
        );
    }

    public function test_photos_survive_a_geeklist_reimport(): void
    {
        GeeklistEntry::whereKey(1001)->update(['photo_urls' => json_encode(['https://cf.geekdo-images.com/p/pic1.jpg'])]);

        app(GeeklistSyncer::class)->import($this->fixture('geeklist.xml'));

        $this->assertSame(['https://cf.geekdo-images.com/p/pic1.jpg'], GeeklistEntry::find(1001)->photo_urls);
    }

    public function test_it_gives_up_quietly_when_the_api_keeps_failing(): void
    {
        GeeklistEntry::whereKey(1001)->update(['photo_urls' => json_encode(['https://cf.geekdo-images.com/p/pic1.jpg'])]);
        Http::fake(['api.geekdo.com/*' => Http::response('Not found', 404)]);

        $stats = app(GeeklistPhotoSyncer::class)->sync();

        $this->assertSame(['pages' => 0, 'entries' => 0, 'withPhotos' => 0, 'failedPages' => 1], $stats);
        $this->assertCount(1, GeeklistEntry::find(1001)->photo_urls, 'what was stored stays');
    }
}
